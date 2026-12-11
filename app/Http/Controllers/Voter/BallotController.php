<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitBallotRequest;
use App\Mail\VoteConfirmation;
use App\Models\AuditLog;
use App\Models\BallotVote;
use App\Models\Election;
use App\Models\VoteReceipt;
use App\Services\InAppNotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class BallotController extends Controller
{
    public function show(Request $request, Election $election): View
    {
        abort_unless($this->eligible($request, $election) && $election->isOpenForVoting(), 404);
        abort_if($election->voteReceipts()->where('voter_id', $request->user()->id)->exists(), 422, 'You have already submitted this ballot.');

        return view('voter.ballot', ['election' => $election->load(['positions' => fn ($query) => $query->with(['candidates' => fn ($candidateQuery) => $candidateQuery->where('is_active', true)->inRandomOrder()])])]);
    }

    public function store(SubmitBallotRequest $request, Election $election, InAppNotificationService $notifications): RedirectResponse
    {
        $selections = $request->validated('selections') ?? [];
        $user = $request->user();
        $receiptReference = (string) Str::uuid();
        $submittedAt = now();

        try {
            DB::transaction(function () use ($request, $election, $selections, $user, $receiptReference, $submittedAt, $notifications): void {
                $lockedElection = Election::query()->sharedLock()->findOrFail($election->id);
                abort_unless($lockedElection->isOpenForVoting() && $lockedElection->isEligible($user), 404);
                abort_if(VoteReceipt::query()->where('election_id', $lockedElection->id)->where('voter_id', $user->id)->exists(), 422, 'You have already submitted this ballot.');

                $positions = $lockedElection->positions()->with(['candidates' => fn ($query) => $query->where('is_active', true)])->get()->keyBy('id');
                abort_if(array_diff(array_keys($selections), $positions->keys()->all()) !== [], 422, 'Invalid ballot position.');
                foreach ($positions as $position) {
                    $selected = array_values(array_unique(array_map('intval', $selections[$position->id] ?? [])));
                    abort_if($position->is_required && $selected === [], 422, "{$position->name} requires a selection.");
                    abort_if(count($selected) > $position->max_votes || $position->candidates->whereIn('id', $selected)->count() !== count($selected), 422, 'Invalid ballot selection.');
                }

                $receipt = VoteReceipt::create([
                    'election_id' => $lockedElection->id,
                    'voter_id' => $user->id,
                    'block_id' => $user->block_id,
                    'receipt_reference' => $receiptReference,
                    'payload_hash' => VoteReceipt::computePayloadHash($receiptReference),
                    'status' => 'confirmed',
                    'submitted_at' => $submittedAt,
                ]);

                $ballotRows = [];
                foreach ($selections as $positionId => $selected) {
                    foreach (array_values(array_unique(array_map('intval', $selected))) as $candidateId) {
                        $ballotRows[] = [
                            'id' => (string) Str::uuid(),
                            'election_id' => $lockedElection->id,
                            'position_id' => (int) $positionId,
                            'candidate_id' => $candidateId,
                        ];
                    }
                }

                shuffle($ballotRows);
                if ($ballotRows !== []) {
                    foreach (array_chunk($ballotRows, 100) as $chunk) {
                        BallotVote::query()->insert($chunk);
                    }
                }

                AuditLog::create([
                    'actor_id' => $user->id,
                    'actor_role' => $user->role,
                    'election_id' => $lockedElection->id,
                    'action' => 'ballot_submitted',
                    'metadata' => ['receipt_reference' => $receipt->receipt_reference],
                    'ip_address' => $request->ip(),
                ]);

                $notifications->notifyUser(
                    $user,
                    'ballot_received',
                    'Your ballot was received',
                    'Your ballot for '.$lockedElection->title.' was recorded successfully. Candidate selections are not included in this notification.',
                    route('voter.records', [], false),
                );
                $notifications->notifyManagers(
                    'ballot_received',
                    'New ballot received',
                    'A ballot was submitted for '.$lockedElection->title.'. Turnout has been updated; voter identity and candidate choices are not shown here.',
                    route('admin.elections.index', [], false),
                );
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            if ($election->voteReceipts()->where('voter_id', $user->id)->useWritePdo()->exists()) {
                abort(422, 'You have already submitted this ballot.');
            }

            throw $exception;
        }

        $redirect = redirect()->route('voter.elections');
        $transport = config('mail.mailers.evoting.transport');

        if (in_array($transport, ['log', 'array'], true)) {
            return $redirect
                ->with('status', 'Your ballot has been recorded. Candidate selections are never included in email receipts.')
                ->with('warning', 'Email confirmation is unavailable because the mail system is in local log mode. Please contact the election administrator.');
        }

        try {
            Mail::mailer('evoting')->to($user->email)->send(new VoteConfirmation(
                electionTitle: $election->title,
                receiptReference: $receiptReference,
                submittedAt: $submittedAt->copy()->timezone(config('app.timezone'))->format('F j, Y g:i A T'),
            ));

            return $redirect->with('status', 'Thank you for voting. A confirmation receipt was sent to your registered email address. Your candidate selections are not included.');
        } catch (Throwable $exception) {
            report($exception);

            return $redirect
                ->with('status', 'Your ballot has been recorded. Do not submit it again; candidate selections are not included in the receipt.')
                ->with('warning', 'The confirmation email could not be sent. Please contact the election administrator.');
        }
    }

    private function eligible(Request $request, Election $election): bool
    {
        return $election->isEligible($request->user());
    }
}
