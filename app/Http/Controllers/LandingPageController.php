<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        $publicStatuses = ['configured', 'open', 'closed', 'published'];
        $now = now();

        $elections = Election::query()
            ->with('block')
            ->whereIn('status', $publicStatuses)
            ->orderByRaw(
                "CASE
                    WHEN status = 'open' AND starts_at <= ? AND ends_at >= ? THEN 0
                    WHEN starts_at >= ? THEN 1
                    ELSE 2
                END",
                [$now, $now, $now],
            )
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        $elections->each(function (Election $election) use ($now): void {
            $isOngoing = $election->status === 'open'
                && $election->starts_at->lte($now)
                && $election->ends_at->gte($now);

            $isCompleted = in_array($election->status, ['closed', 'published'], true)
                || $election->ends_at->lt($now);

            $election->setAttribute(
                'public_status',
                $isOngoing ? 'Ongoing' : ($isCompleted ? 'Completed' : 'Upcoming'),
            );
        });

        $candidates = Candidate::query()
            ->where('is_active', true)
            ->whereHas('position.election', fn (Builder $query) => $query->whereIn('status', $publicStatuses))
            ->with(['position.election.block'])
            ->orderBy('full_name')
            ->limit(6)
            ->get();

        return view('landing', compact('elections', 'candidates'));
    }
}
