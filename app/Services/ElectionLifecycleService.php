<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Election;
use App\Models\ElectionResultSnapshot;
use App\Models\ElectionStatusLog;
use Illuminate\Support\Facades\DB;

class ElectionLifecycleService
{
    /**
     * Close elections whose scheduled end time has passed, then publish clean tallies.
     * Elections that fail the vote-limit reconciliation stay closed for administrator review.
     *
     * @return array{closed: int, published: int, needs_review: int}
     */
    public function finalizeExpired(InAppNotificationService $notifications): array
    {
        $electionIds = Election::query()
            ->where('status', 'open')
            ->where('ends_at', '<=', now())
            ->orderBy('id')
            ->pluck('id');

        $counts = ['closed' => 0, 'published' => 0, 'needs_review' => 0];

        foreach ($electionIds as $electionId) {
            $result = $this->finalizeOne((int) $electionId, $notifications);

            if ($result === null) {
                continue;
            }

            $counts['closed']++;
            $counts[$result === 'published' ? 'published' : 'needs_review']++;
        }

        return $counts;
    }

    private function finalizeOne(int $electionId, InAppNotificationService $notifications): ?string
    {
        return DB::transaction(function () use ($electionId, $notifications): ?string {
            $now = now();
            $election = Election::query()
                ->with(['positions.candidates'])
                ->lockForUpdate()
                ->find($electionId);

            if (! $election || $election->status !== 'open' || $election->ends_at->isFuture()) {
                return null;
            }

            $election->update(['status' => 'closed']);
            ElectionStatusLog::create([
                'election_id' => $election->id,
                'from_status' => 'open',
                'to_status' => 'closed',
                'changed_by' => null,
                'note' => 'Automatically closed when the scheduled voting end time was reached.',
                'changed_at' => $now,
            ]);
            AuditLog::create([
                'actor_id' => null,
                'actor_role' => 'system',
                'election_id' => $election->id,
                'action' => 'election_closed',
                'metadata' => ['from_status' => 'open', 'to_status' => 'closed', 'reason' => 'scheduled_end_time'],
                'created_at' => $now,
            ]);

            [$results, $reconciles] = $this->buildResultSnapshot($election);

            if (! $reconciles) {
                $notifications->notifyEligibleStudents(
                    $election,
                    'election_closed',
                    'Voting has closed',
                    'Voting has closed for '.$election->title.'. Results are being reviewed before publication.',
                    route('voter.elections', [], false),
                );
                $notifications->notifyManagers(
                    'reconciliation_review',
                    'Election tally needs review',
                    $election->title.' closed automatically, but its tally needs administrator review before results can be published.',
                    route('admin.results.show', $election, false),
                );
                AuditLog::create([
                    'actor_id' => null,
                    'actor_role' => 'system',
                    'election_id' => $election->id,
                    'action' => 'results_reconciliation_review_required',
                    'metadata' => ['reason' => 'position_vote_limit_or_candidate_check_failed'],
                    'created_at' => $now,
                ]);

                return 'needs_review';
            }

            ElectionResultSnapshot::create([
                'election_id' => $election->id,
                'results' => $results,
                'published_by' => null,
                'published_at' => $now,
            ]);
            $election->update(['status' => 'published']);
            ElectionStatusLog::create([
                'election_id' => $election->id,
                'from_status' => 'closed',
                'to_status' => 'published',
                'changed_by' => null,
                'note' => 'Results automatically published after scheduled closing and successful reconciliation.',
                'changed_at' => $now,
            ]);
            AuditLog::create([
                'actor_id' => null,
                'actor_role' => 'system',
                'election_id' => $election->id,
                'action' => 'results_published',
                'metadata' => ['from_status' => 'closed', 'to_status' => 'published', 'reason' => 'scheduled_end_time'],
                'created_at' => $now,
            ]);

            $notifications->notifyEligibleStudents(
                $election,
                'results_published',
                'Election results are available',
                'The official results for '.$election->title.' have been published. View the final totals by position.',
                route('voter.results.show', $election, false),
            );
            $notifications->notifyManagers(
                'results_published',
                'Election results published automatically',
                'The scheduled voting period for '.$election->title.' ended. The reconciled results are now published.',
                route('admin.results.show', $election, false),
            );

            return 'published';
        });
    }

    /**
     * @return array{0: array{receipt_count: int, positions: array<int, array<string, mixed>>}, 1: bool}
     */
    private function buildResultSnapshot(Election $election): array
    {
        $receiptCount = $election->voteReceipts()->where('status', 'confirmed')->count();
        $positions = [];
        $reconciles = $election->positions->isNotEmpty();

        foreach ($election->positions as $position) {
            $voteCounts = DB::table('ballot_votes')
                ->select('candidate_id', DB::raw('COUNT(*) as votes'))
                ->where('election_id', $election->id)
                ->where('position_id', $position->id)
                ->groupBy('candidate_id')
                ->pluck('votes', 'candidate_id');

            $candidateRows = $position->candidates->map(fn ($candidate): array => [
                'candidate_id' => $candidate->id,
                'candidate_name' => $candidate->full_name,
                'party' => $candidate->party,
                'photo_path' => $candidate->photo_path,
                'is_active' => $candidate->is_active,
                'votes' => (int) ($voteCounts[$candidate->id] ?? 0),
            ])->values()->all();

            $positionVotes = array_sum(array_column($candidateRows, 'votes'));
            $withinBallotLimit = $positionVotes <= ($receiptCount * max(1, $position->max_votes));
            $hasActiveCandidate = collect($candidateRows)->contains(fn (array $row): bool => $row['is_active']);
            $reconciles = $reconciles && $withinBallotLimit && $hasActiveCandidate;
            $topVotes = $candidateRows === [] ? 0 : max(array_column($candidateRows, 'votes'));
            $winners = $topVotes > 0
                ? array_values(array_map(
                    fn (array $row): int => (int) $row['candidate_id'],
                    array_filter($candidateRows, fn (array $row): bool => $row['votes'] === $topVotes),
                ))
                : [];

            $positions[] = [
                'id' => $position->id,
                'name' => $position->name,
                'max_votes' => $position->max_votes,
                'total_votes' => $positionVotes,
                'winner_candidate_ids' => $winners,
                'votes' => $candidateRows,
            ];
        }

        return [['receipt_count' => $receiptCount, 'positions' => $positions], $reconciles];
    }
}
