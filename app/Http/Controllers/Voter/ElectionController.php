<?php

namespace App\Http\Controllers\Voter;

use App\Http\Controllers\Controller;
use App\Models\Election;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->role !== 'voter' || ! $user->block_id || ! $user->block()->where('program', 'BSIT')->exists()) {
            $elections = collect();
        } else {
            $now = now();
            $elections = Election::query()
                ->whereIn('status', ['configured', 'open', 'closed', 'published'])
                ->where(fn ($query) => $query
                    ->where('scope', 'all_cics')
                    ->orWhere(fn ($blockQuery) => $blockQuery->where('scope', 'block')->where('block_id', $user->block_id)))
                ->where(fn ($query) => $query
                    ->where('status', 'configured')
                    ->orWhereHas('eligibilities', fn ($eligibilityQuery) => $eligibilityQuery
                        ->where('voter_id', $user->id)
                        ->where('block_id', $user->block_id)))
                ->with('block')
                ->orderByRaw(
                    "CASE
                        WHEN status = 'open' AND starts_at <= ? AND ends_at >= ? THEN 0
                        WHEN status = 'configured' THEN 1
                        WHEN starts_at >= ? THEN 2
                        ELSE 3
                    END",
                    [$now, $now, $now],
                )
                ->orderByDesc('starts_at')
                ->get();
        }

        $votedElectionIds = $user->voteReceipts()->pluck('election_id')->all();

        return view('voter.elections', compact('elections', 'votedElectionIds'));
    }
}
