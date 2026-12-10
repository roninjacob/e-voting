<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Services\ElectionResultsPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublishedResultsController extends Controller
{
    public function index(Request $request): View
    {
        $elections = Election::query()
            ->where('status', 'published')
            ->whereHas('eligibilities', fn ($query) => $query->where('voter_id', $request->user()->id))
            ->with('block')
            ->latest()
            ->get();

        return view('voter.results', [
            'elections' => $elections,
            'election' => null,
            'positionStats' => [],
            'receiptCount' => 0,
        ]);
    }

    public function show(Request $request, Election $election): View
    {
        abort_unless($election->status === 'published', 404);
        abort_unless($election->isEligible($request->user()), 403);

        AuditLog::create([
            'actor_id' => $request->user()?->id,
            'actor_role' => $request->user()?->role,
            'election_id' => $election->id,
            'action' => 'results_viewed',
            'metadata' => ['view_type' => 'voter'],
            'ip_address' => $request->ip(),
        ]);

        $receiptCount = $election->voteReceipts()->count();
        $positionStats = [];
        foreach ($election->positions()->with('candidates')->get() as $position) {
            $voteCounts = DB::table('ballot_votes')
                ->select('candidate_id', DB::raw('COUNT(*) as votes'))
                ->where('election_id', $election->id)
                ->where('position_id', $position->id)
                ->groupBy('candidate_id')
                ->pluck('votes', 'candidate_id');
            $candidateRows = $position->candidates
                ->map(fn ($candidate): object => (object) [
                    'candidate_id' => $candidate->id,
                    'name' => $candidate->full_name,
                    'party' => $candidate->party,
                    'photo_path' => $candidate->photo_path,
                    'votes' => (int) ($voteCounts[$candidate->id] ?? 0),
                ])
                ->sortByDesc('votes')
                ->values();
            $totalVotes = (int) $candidateRows->sum('votes');

            $positionStats[] = [
                'position' => $position,
                'candidate_rows' => $candidateRows,
                'total_votes' => $totalVotes,
                'unused_selections' => max(0, ($receiptCount * max(1, $position->max_votes)) - $totalVotes),
            ];
        }

        $elections = Election::query()
            ->where('status', 'published')
            ->whereHas('eligibilities', fn ($query) => $query->where('voter_id', $request->user()->id))
            ->with('block')
            ->latest()
            ->get();

        return view('voter.results', compact('elections', 'election', 'positionStats', 'receiptCount'));
    }

    public function export(Request $request, Election $election, ElectionResultsPdfService $pdf): Response
    {
        abort_unless($election->status === 'published', 404);
        abort_unless($election->isEligible($request->user()), 403);

        AuditLog::create([
            'actor_id' => $request->user()?->id,
            'actor_role' => $request->user()?->role,
            'election_id' => $election->id,
            'action' => 'results_exported',
            'metadata' => ['format' => 'pdf'],
            'ip_address' => $request->ip(),
        ]);

        $filename = 'cics-results-'.(Str::slug($election->title) ?: 'election').'.pdf';

        return response($pdf->render($election), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
