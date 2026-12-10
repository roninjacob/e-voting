<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreElectionRequest;
use App\Models\AuditLog;
use App\Models\Block;
use App\Models\Election;
use App\Models\ElectionEligibility;
use App\Models\ElectionResultSnapshot;
use App\Models\ElectionStatusLog;
use App\Models\User;
use App\Services\InAppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(): View
    {
        return view('admin.elections', [
            'elections' => Election::query()->with('block')->latest()->get(),
            'blocks' => Block::query()->where('program', 'BSIT')->orderBy('year_level')->orderBy('semester')->orderByRaw("CASE WHEN track = 'BA' THEN 0 WHEN track = 'NT' THEN 1 ELSE 2 END")->orderBy('section')->get(),
        ]);
    }

    public function store(StoreElectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if ($validated['scope'] === 'all_cics') {
            $validated['block_id'] = null;
        }

        Election::create([...$validated, 'created_by' => $request->user()->id]);

        return back()->with('status', 'Draft election created.');
    }

    public function update(StoreElectionRequest $request, Election $election): RedirectResponse
    {
        abort_unless($election->status === 'draft', 422, 'Only draft elections can be edited.');
        $validated = $request->validated();
        if ($validated['scope'] === 'all_cics') {
            $validated['block_id'] = null;
        }
        $election->update($validated);

        return back()->with('status', 'Election updated.');
    }

    public function destroy(Election $election): RedirectResponse
    {
        abort_unless(in_array($election->status, ['draft', 'configured'], true), 422);
        $election->delete();

        return back()->with('status', 'Election deleted.');
    }

    public function transition(Request $request, Election $election, InAppNotificationService $notifications): RedirectResponse
    {
        $next = ['draft' => 'configured', 'configured' => 'open', 'open' => 'closed', 'closed' => 'published'][$election->status] ?? null;
        abort_unless($next, 422, 'This election cannot be advanced.');
        if ($next === 'configured') {
            if (! $election->positions()->exists()) {
                return back()->with('error', 'Add at least one position before finishing setup.');
            }
            if ($election->positions()->whereDoesntHave('candidates', fn ($query) => $query->where('is_active', true))->exists()) {
                return back()->with('error', 'Add an active candidate for every position before finishing setup.');
            }
        }
        if ($next === 'open') {
            abort_unless($election->positions()->exists(), 422, 'Add at least one position before opening.');
            abort_unless(! $election->positions()->whereDoesntHave('candidates', fn ($query) => $query->where('is_active', true))->exists(), 422, 'Every position needs at least one active candidate before opening.');
            abort_unless($election->isAllCics() || $election->block()->where('program', 'BSIT')->exists(), 422, 'Only CICS blocks may participate in elections.');
        }
        DB::transaction(function () use ($election, $next, $request, $notifications): void {
            $expectedStatus = $election->status;
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            abort_unless($election->status === $expectedStatus, 422, 'Election status changed. Refresh and try again.');
            $from = $election->status;

            if ($next === 'open') {
                $eligibleVoters = User::query()
                    ->where('role', 'voter')
                    ->where('email', 'like', '%@g.batstate-u.edu.ph')
                    ->whereNotNull('email_verified_at')
                    ->where('is_verified', true)
                    ->where('is_active', true)
                    ->whereNotNull('block_id')
                    ->whereHas('block', fn ($query) => $query->where('program', 'BSIT'))
                    ->when(! $election->isAllCics(), fn ($query) => $query->where('block_id', $election->block_id))
                    ->lockForUpdate()
                    ->get(['id', 'block_id']);

                abort_unless($eligibleVoters->isNotEmpty(), 422, 'No verified, active voters are eligible for this election.');

                $now = now();
                $eligibilityRows = $eligibleVoters->map(fn (User $voter): array => [
                    'election_id' => $election->id,
                    'voter_id' => $voter->id,
                    'block_id' => $voter->block_id,
                    'cached_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                foreach (array_chunk($eligibilityRows, 500) as $chunk) {
                    ElectionEligibility::query()->insert($chunk);
                }
            }

            $election->update(['status' => $next]);
            ElectionStatusLog::create(['election_id' => $election->id, 'from_status' => $from, 'to_status' => $next, 'changed_by' => $request->user()->id]);

            if ($next === 'open') {
                $isLive = $election->starts_at->lte(now());
                $startsAt = $election->starts_at->copy()->timezone(config('app.timezone'))->format('M j, Y g:i A');
                $notifications->notifyEligibleStudents(
                    $election,
                    'election_scheduled',
                    $isLive ? 'Voting is now open' : 'Election scheduled',
                    $isLive
                        ? 'Voting is now open for '.$election->title.'. Review the candidates and submit your ballot before the closing time.'
                        : 'The election '.$election->title.' is scheduled to begin on '.$startsAt.'.',
                    route('voter.elections', [], false),
                );
            } elseif ($next === 'closed') {
                $notifications->notifyEligibleStudents(
                    $election,
                    'election_closed',
                    'Voting has closed',
                    'Voting has closed for '.$election->title.'. Results will appear after the election committee publishes them.',
                    route('voter.elections', [], false),
                );
            } elseif ($next === 'published') {
                $notifications->notifyEligibleStudents(
                    $election,
                    'results_published',
                    'Election results are available',
                    'The official results for '.$election->title.' have been published. View the final totals by position.',
                    route('voter.results.show', $election, false),
                );
            }

            $notificationType = match ($next) {
                'open' => 'election_scheduled',
                'closed' => 'election_closed',
                'published' => 'results_published',
                default => null,
            };
            if ($notificationType) {
                $notifications->notifyManagers(
                    $notificationType,
                    'Election status updated',
                    $election->title.' is now '.str_replace('_', ' ', $next).'.',
                    $next === 'published' ? route('admin.results.show', $election, false) : route('admin.elections.index', [], false),
                    $request->user()->id,
                );
            }

            if ($next === 'published') {
                ElectionResultSnapshot::create([
                    'election_id' => $election->id,
                    'results' => $this->resultSnapshot($election),
                    'published_by' => $request->user()->id,
                    'published_at' => now(),
                ]);
            }

            if (in_array($next, ['closed', 'published'], true)) {
                AuditLog::create([
                    'actor_id' => $request->user()->id,
                    'actor_role' => $request->user()->role,
                    'election_id' => $election->id,
                    'action' => $next === 'closed' ? 'election_closed' : 'results_published',
                    'metadata' => ['from_status' => $from, 'to_status' => $next],
                    'ip_address' => $request->ip(),
                ]);
            }
        });

        return back()->with('status', "Election is now {$next}.");
    }

    /**
     * @return array{receipt_count: int, positions: array<int, array{id: int, name: string, votes: array<int, array{candidate_id: int, candidate_name: string, votes: int}>}>}
     */
    private function resultSnapshot(Election $election): array
    {
        $positions = $election->positions()->with('candidates')->get()->map(function ($position) use ($election): array {
            $voteCounts = $position->ballotVotes()
                ->select('candidate_id', DB::raw('COUNT(*) as votes'))
                ->where('election_id', $election->id)
                ->groupBy('candidate_id')
                ->pluck('votes', 'candidate_id');

            return [
                'id' => $position->id,
                'name' => $position->name,
                'votes' => $position->candidates->map(fn ($candidate): array => [
                    'candidate_id' => $candidate->id,
                    'candidate_name' => $candidate->full_name,
                    'votes' => (int) ($voteCounts[$candidate->id] ?? 0),
                ])->values()->all(),
            ];
        })->all();

        return [
            'receipt_count' => $election->voteReceipts()->count(),
            'positions' => $positions,
        ];
    }
}
