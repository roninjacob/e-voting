<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\AccountEmailChangeOtp;
use App\Models\AccountEmailChangeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class AccountEmailChangeController extends Controller
{
    public function create(): View
    {
        return view('auth.request-email-change', [
            'title' => 'Update account email | CICS E-Voting',
        ]);
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $request->merge([
            'student_id' => $this->formatStudentId($request->input('student_id')),
            'new_email' => mb_strtolower(trim((string) $request->input('new_email', ''))),
        ]);

        $validated = $request->validate([
            'student_id' => ['required', 'regex:/^\d{2}-\d{5}$/'],
            'new_email' => ['required', 'email', 'max:255', 'ends_with:@g.batstate-u.edu.ph'],
        ], [
            'student_id.regex' => 'Enter the 7-digit SR code in the format 24-12345.',
            'new_email.ends_with' => 'Use your BatStateU school email address.',
        ]);

        $user = User::query()
            ->where('student_id', $validated['student_id'])
            ->where('role', 'voter')
            ->first();

        if (! $user) {
            return back()->with('status', 'If the SR code matches a CICS student account, a code will be sent to the new school email address.');
        }

        if (mb_strtolower($user->email) === $validated['new_email']) {
            return back()->withErrors(['new_email' => "Enter an email address different from the account's current email."])->withInput();
        }

        if (User::query()->where('email', $validated['new_email'])->whereKeyNot($user->getKey())->exists()) {
            return back()->withErrors(['new_email' => 'This email address is already in use.'])->withInput();
        }

        $alreadyAwaitingReview = AccountEmailChangeRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending_review')
            ->exists();

        if ($alreadyAwaitingReview) {
            return back()->with('status', 'A verified email-change request is already awaiting approval. Contact the election administrator if you need help.');
        }

        $previousRequests = AccountEmailChangeRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'awaiting_verification')
            ->get();

        foreach ($previousRequests as $previousRequest) {
            Cache::forget($this->cacheKey($previousRequest->id));
            $previousRequest->update(['status' => 'superseded']);
        }

        $changeRequest = AccountEmailChangeRequest::create([
            'user_id' => $user->id,
            'new_email' => $validated['new_email'],
            'status' => 'awaiting_verification',
        ]);

        $code = (string) random_int(100000, 999999);
        $cached = Cache::put($this->cacheKey($changeRequest->id), Hash::make($code), now()->addMinutes(10));

        if (! $cached) {
            $changeRequest->update(['status' => 'delivery_failed']);

            return back()->withErrors([
                'new_email' => 'We could not prepare a verification code right now. Please try again later.',
            ])->withInput();
        }

        try {
            Mail::mailer('evoting')
                ->to($changeRequest->new_email)
                ->send(new AccountEmailChangeOtp($code));
        } catch (Throwable $exception) {
            Cache::forget($this->cacheKey($changeRequest->id));
            $changeRequest->update(['status' => 'delivery_failed']);
            report($exception);

            return back()->withErrors([
                'new_email' => 'We could not send the verification code. The account email has not changed. Please try again later or contact the administrator.',
            ])->withInput();
        }

        $request->session()->put('account_email_change_request_id', $changeRequest->id);

        return redirect()->route('password.email-change.challenge')
            ->with('status', 'We sent a 6-digit code to the new email address. It expires in 10 minutes.');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $changeRequest = $this->sessionRequest($request);

        if (! $changeRequest) {
            return redirect()->route('password.email-change.request');
        }

        return view('auth.verify-email-change', [
            'title' => 'Verify new email | CICS E-Voting',
            'changeRequest' => $changeRequest,
        ]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $changeRequest = $this->sessionRequest($request);

        if (! $changeRequest) {
            return redirect()->route('password.email-change.request')->withErrors([
                'code' => 'The verification request expired. Start the email-change process again.',
            ]);
        }

        $hashedCode = Cache::get($this->cacheKey($changeRequest->id));

        if (! is_string($hashedCode) || ! Hash::check($validated['code'], $hashedCode)) {
            return back()->withErrors([
                'code' => 'The code is invalid or expired. Request a new code and try again.',
            ]);
        }

        $changeRequest->update([
            'status' => 'pending_review',
            'email_verified_at' => now(),
        ]);
        Cache::forget($this->cacheKey($changeRequest->id));
        $request->session()->forget('account_email_change_request_id');

        return redirect()->route('password.request')->with('status', 'The new email has been verified. It is awaiting election administrator approval before it can be used for the account.');
    }

    private function sessionRequest(Request $request): ?AccountEmailChangeRequest
    {
        $requestId = $request->session()->get('account_email_change_request_id');

        if (! is_numeric($requestId)) {
            return null;
        }

        return AccountEmailChangeRequest::query()
            ->whereKey((int) $requestId)
            ->where('status', 'awaiting_verification')
            ->first();
    }

    private function cacheKey(int $requestId): string
    {
        return 'account-email-change-otp:'.$requestId;
    }

    private function formatStudentId(mixed $studentId): mixed
    {
        if (! is_string($studentId)) {
            return $studentId;
        }

        $digits = preg_replace('/\D/', '', trim($studentId));

        return is_string($digits) && preg_match('/^\d{7}$/', $digits) === 1
            ? substr($digits, 0, 2).'-'.substr($digits, 2)
            : trim($studentId);
    }
}
