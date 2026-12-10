@php
    $rows = $stat['candidate_rows'];
    $totalVotes = (int) ($stat['position_ballots'] ?? $stat['total_votes'] ?? $rows->sum('votes'));
    $topVotes = (int) ($rows->max('votes') ?? 0);
    $topCount = $topVotes > 0 ? $rows->where('votes', $topVotes)->count() : 0;
    $isTied = $topCount > 1;
    $currentRank = 0;
    $previousVotes = null;
@endphp

<section class="results-position-card">
    <header class="results-position-heading">
        <span class="results-position-icon" aria-hidden="true"><i class="bi bi-award"></i></span>
        <div class="results-position-title">
            <span>Final tally</span>
            <h3>{{ $stat['position']->name }}</h3>
            <p>Candidate ranking by votes received</p>
        </div>
        @if(isset($stat['reconciles']))
            <span class="results-check-badge {{ $stat['reconciles'] ? 'is-ok' : 'is-review' }}">
                <i class="bi {{ $stat['reconciles'] ? 'bi-check-circle' : 'bi-exclamation-triangle' }}" aria-hidden="true"></i>
                {{ $stat['reconciles'] ? 'Reconciled' : 'Needs review' }}
            </span>
        @endif
    </header>

    <div class="results-rank-list">
        @forelse($rows as $row)
            @php
                if ($previousVotes === null || (int) $row->votes !== (int) $previousVotes) {
                    $currentRank = $loop->iteration;
                }
                $previousVotes = (int) $row->votes;
                $isTop = $topVotes > 0 && (int) $row->votes === $topVotes;
                $share = $totalVotes > 0 ? round(((int) $row->votes / $totalVotes) * 100, 2) : 0;
            @endphp
            <article class="results-rank-card {{ $isTop ? 'is-top' : '' }}">
                <span class="results-rank-number" aria-label="Rank {{ $currentRank }}">{{ str_pad((string) $currentRank, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="results-candidate-photo" aria-hidden="true">
                    @if($row->photo_path)
                        <img src="{{ asset('storage/' . $row->photo_path) }}" alt="" loading="lazy" onerror="this.remove()">
                    @endif
                    <span>{{ collect(explode(' ', trim($row->name)))->filter()->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode('') }}</span>
                </span>
                <div class="results-candidate-info">
                    <div class="results-candidate-title">
                        <h4>{{ $row->name }}</h4>
                        @if($isTop)
                            <span class="results-winner-badge"><i class="bi {{ $isTied ? 'bi-people' : 'bi-trophy' }}" aria-hidden="true"></i>{{ $isTied ? 'Tied lead' : 'Winner' }}</span>
                        @elseif(isset($row->is_active) && !$row->is_active)
                            <span class="results-inactive-badge">Inactive</span>
                        @endif
                    </div>
                    @if(filled($row->party ?? null))
                        <p class="results-candidate-party">{{ $row->party }}</p>
                    @else
                        <p class="results-candidate-party">No partylist listed</p>
                    @endif
                    <div class="results-share-track" role="progressbar" aria-label="{{ $share }} percent of recorded selections" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $share }}">
                        <span style="width: {{ $share }}%"></span>
                    </div>
                    <span class="results-share-label">{{ number_format($share, 2) }}% of selections</span>
                </div>
                <div class="results-vote-total">
                    <strong>{{ number_format((int) $row->votes) }}</strong>
                    <span>votes</span>
                </div>
            </article>
        @empty
            <div class="results-empty-position"><i class="bi bi-info-circle" aria-hidden="true"></i> No candidates are listed for this position.</div>
        @endforelse
    </div>

    <footer class="results-position-footer">
        <span><i class="bi bi-check2-square" aria-hidden="true"></i> Selections counted <strong>{{ number_format($totalVotes) }}</strong></span>
        <span><i class="bi bi-dash-circle" aria-hidden="true"></i> Unused selection slots <strong>{{ number_format((int) $stat['unused_selections']) }}</strong></span>
    </footer>
</section>
