<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Voter\ElectionController;
use App\Models\Election;
use App\Models\ElectionStatusLog;
use App\Models\User;
use App\Models\VoteReceipt;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        if (! $user->isElectionManager()) {
            return app(ElectionController::class)->index($request);
        }

        $elections = Election::query()
            ->with('block')
            ->withCount([
                'eligibilities',
                'voteReceipts as confirmed_vote_receipts_count' => fn ($query) => $query->where('status', 'confirmed'),
            ])
            ->latest()
            ->get();

        $activeElection = $elections
            ->filter(fn (Election $election) => $election->isOpenForVoting())
            ->sortBy('ends_at')
            ->first();
        $spotlightElection = $activeElection
            ?? $elections->firstWhere('status', 'open')
            ?? $elections->firstWhere('status', 'configured')
            ?? $elections->firstWhere('status', 'draft');

        $electionHistory = $elections
            ->filter(fn (Election $election) => in_array($election->status, ['open', 'closed', 'published'], true))
            ->take(5)
            ->values();

        // Keep the dashboard useful before the first election has opened too.
        if ($electionHistory->isEmpty()) {
            $electionHistory = $elections->take(5)->values();
        }

        $historyBallotTotal = (int) $electionHistory->sum('confirmed_vote_receipts_count');
        $historyMaxBallots = max(1, (int) $electionHistory->max('confirmed_vote_receipts_count'));

        $lifecycleCounts = collect(['draft', 'configured', 'open', 'closed', 'published'])
            ->mapWithKeys(fn (string $status) => [$status => $elections->where('status', $status)->count()]);

        return view('admin.dashboard', [
            'elections' => $elections,
            'activeElection' => $activeElection,
            'spotlightElection' => $spotlightElection,
            'electionHistory' => $electionHistory,
            'historyBallotTotal' => $historyBallotTotal,
            'historyMaxBallots' => $historyMaxBallots,
            'lifecycleCounts' => $lifecycleCounts,
            'recentLogs' => ElectionStatusLog::query()->with(['election', 'changedBy'])->latest('changed_at')->take(8)->get(),
            'receiptCount' => VoteReceipt::query()->where('status', 'confirmed')->count(),
            'pendingStudentCount' => User::query()->where('role', 'voter')->where('is_verified', false)->count(),
        ]);
    }
}
