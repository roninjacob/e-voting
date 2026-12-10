<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountEmailChangeRequest;
use App\Models\AuditLog;
use App\Models\Block;
use App\Models\ElectionEligibility;
use App\Models\User;
use App\Services\InAppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $activeBlockId = $request->input('block_id');

        $pendingQuery = User::where('role', 'voter')->where('is_verified', false)->with('block');
        $verifiedQuery = User::where('role', 'voter')->where('is_verified', true)->with('block');

        if ($activeBlockId) {
            $pendingQuery->where('block_id', $activeBlockId);
            $verifiedQuery->where('block_id', $activeBlockId);
        }

        $pending = $pendingQuery->get()->groupBy(fn ($user) => $user->block_id ?? 'Unassigned')->sortKeys();
        $verified = $verifiedQuery->get()->groupBy(fn ($user) => $user->block_id ?? 'Unassigned')->sortKeys();
        $allBlocks = Block::query()->orderBy('year_level')->orderBy('semester')->orderByRaw("CASE WHEN track = 'BA' THEN 0 WHEN track = 'NT' THEN 1 ELSE 2 END")->orderBy('section')->get();

        $totalPendingCount = User::where('role', 'voter')->where('is_verified', false)->count();
        $totalVerifiedCount = User::where('role', 'voter')->where('is_verified', true)->count();
        $pendingEmailChangesQuery = AccountEmailChangeRequest::query()
            ->where('status', 'pending_review')
            ->with(['user.block'])
            ->orderBy('email_verified_at');

        if ($activeBlockId) {
            $pendingEmailChangesQuery->whereHas('user', fn ($query) => $query->where('block_id', $activeBlockId));
        }

        $pendingEmailChanges = $pendingEmailChangesQuery->get();

        return view('admin.students', compact('pending', 'verified', 'allBlocks', 'activeBlockId', 'totalPendingCount', 'totalVerifiedCount', 'pendingEmailChanges'));
    }

    public function approveEmailChange(Request $request, AccountEmailChangeRequest $accountEmailChangeRequest): RedirectResponse
    {
        $accountEmailChangeRequest->loadMissing('user');
        $user = $accountEmailChangeRequest->user;

        if ($accountEmailChangeRequest->status !== 'pending_review'
            || ! $accountEmailChangeRequest->email_verified_at
            || ! $user
            || $user->role !== 'voter') {
            return back()->with('error', 'This email-change request is not ready for approval.');
        }

        $newEmail = mb_strtolower($accountEmailChangeRequest->new_email);

        if (User::query()->where('email', $newEmail)->whereKeyNot($user->getKey())->exists()) {
            return back()->with('error', 'The requested email is already assigned to another account.');
        }

        $previousEmail = $user->email;
        $admin = $request->user();

        DB::transaction(function () use ($accountEmailChangeRequest, $user, $newEmail, $previousEmail, $admin, $request): void {
            Password::deleteToken($user);
            $user->update([
                'email' => $newEmail,
                'email_verified_at' => now(),
            ]);
            $accountEmailChangeRequest->update([
                'status' => 'approved',
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $admin?->id,
                'actor_role' => $admin?->role,
                'action' => 'student_email_changed',
                'metadata' => [
                    'student_user_id' => $user->id,
                    'student_id' => $user->student_id,
                    'previous_email' => $previousEmail,
                    'new_email' => $newEmail,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        try {
            $status = Password::sendResetLink(['email' => $newEmail]);
        } catch (Throwable $exception) {
            report($exception);
            Password::deleteToken($user);

            return back()->with('warning', 'The email change was approved, but the reset link could not be delivered. The student can request another link after email delivery is restored.');
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Email change approved. A password-reset link was sent to the new email.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->with('warning', 'Email change approved. A reset link was recently requested; wait before sending another, or have the student check the new inbox.');
        }

        return back()->with('warning', 'Email change approved. The student can request a password-reset link from the login page.');
    }

    public function rejectEmailChange(Request $request, AccountEmailChangeRequest $accountEmailChangeRequest): RedirectResponse
    {
        if ($accountEmailChangeRequest->status !== 'pending_review') {
            return back()->with('error', 'This email-change request is no longer pending.');
        }

        $admin = $request->user();
        $accountEmailChangeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $admin?->id,
            'reviewed_at' => now(),
        ]);

        AuditLog::create([
            'actor_id' => $admin?->id,
            'actor_role' => $admin?->role,
            'action' => 'student_email_change_rejected',
            'metadata' => [
                'student_user_id' => $accountEmailChangeRequest->user_id,
                'student_id' => $accountEmailChangeRequest->user?->student_id,
                'requested_email' => $accountEmailChangeRequest->new_email,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Email-change request rejected. The account email was not changed.');
    }

    public function verify(User $user, InAppNotificationService $notifications): RedirectResponse
    {
        if ($user->role === 'voter') {
            $wasPending = ! $user->is_verified;
            $user->update(['is_verified' => true]);

            if ($wasPending) {
                $notifications->notifyUser(
                    $user,
                    'account_approved',
                    'Student account approved',
                    'Your account has been approved. You can now sign in and check your eligible elections.',
                    route('voter.elections', [], false),
                );
            }

            return back()->with('success', 'Student verified successfully.');
        }

        return back()->with('error', 'Invalid student record.');
    }

    public function reject(User $user): RedirectResponse
    {
        if ($user->role === 'voter' && ! $user->is_verified) {
            $user->delete();

            return back()->with('success', 'Student registration rejected and removed.');
        }

        return back()->with('error', 'Unable to reject student.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->role !== 'voter') {
            return back()->with('error', 'Unable to change this account status.');
        }

        $active = DB::transaction(function () use ($request, $user): ?bool {
            $student = User::query()->lockForUpdate()->findOrFail($user->id);
            $nextActive = ! $student->is_active;

            if (! $nextActive && ElectionEligibility::query()
                ->where('voter_id', $student->id)
                ->whereHas('election', fn ($query) => $query->where('status', 'open'))
                ->exists()) {
                return null;
            }

            $student->update(['is_active' => $nextActive]);

            AuditLog::create([
                'actor_id' => $request->user()?->id,
                'actor_role' => $request->user()?->role,
                'action' => $nextActive ? 'student_account_activated' : 'student_account_deactivated',
                'metadata' => [
                    'student_user_id' => $student->id,
                    'student_id' => $student->student_id,
                    'is_active' => $nextActive,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $nextActive;
        });

        if ($active === null) {
            return back()->with('error', 'This account cannot be deactivated while an election the student is eligible for is open. Wait until voting closes so the student can cast a ballot.');
        }

        return back()->with('success', $active
            ? 'Student account reactivated. The student can sign in again.'
            : 'Student account deactivated. Election history has been kept, and the student can no longer sign in.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->role === 'voter') {
            if (ElectionEligibility::query()->where('voter_id', $user->id)->exists()) {
                return back()->with('error', 'A voter included in an opened election cannot be removed.');
            }

            $user->delete();

            return back()->with('success', 'Student removed.');
        }

        return back()->with('error', 'Unable to remove user.');
    }
}
