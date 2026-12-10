<x-layouts.app title="Election Results">
<div class="dashboard-topline">
    <span><i class="bi bi-bar-chart" aria-hidden="true"></i> My dashboard <span>/</span> Election results</span>
    @if($election)
        <span class="badge-status badge-published">Published</span>
    @endif
</div>

<div class="page-header">
    <h2>Election Results</h2>
    <div class="election-status-bar"><span>Published results for elections assigned to your block</span></div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <section class="dashboard-panel">
            <div class="dashboard-panel-head">
                <div><h2><i class="bi bi-list-check dashboard-heading-icon me-2" aria-hidden="true"></i>Published elections</h2><p>Select an election to view its results.</p></div>
            </div>
            <div class="dashboard-panel-body results-election-list">
                @forelse($elections as $item)
                    <a href="{{ route('voter.results.show', $item) }}" class="results-election-item {{ $election?->id === $item->id ? 'is-active' : '' }}">
                        <strong>{{ $item->title }}</strong>
                        <span>{{ $item->scopeLabel() }} &middot; Published</span>
                    </a>
                @empty
                    <p class="dashboard-muted mb-0">No published results are available for your block yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="col-lg-8">
        @if(!$election)
            <section class="dashboard-panel">
                <div class="dashboard-empty">
                    <span class="dashboard-empty-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
                    <h3>{{ $elections->isEmpty() ? 'Results are not available yet' : 'Select an election' }}</h3>
                    <p>{{ $elections->isEmpty() ? 'Published election results assigned to your block will appear here.' : 'Choose a published election from the list to see candidate rankings and vote totals.' }}</p>
                </div>
            </section>
        @else
            <div class="results-public-hero">
                <div>
                    <span class="results-public-eyebrow"><i class="bi bi-check-circle" aria-hidden="true"></i> Official election results</span>
                    <h2>{{ $election->title }}</h2>
                    <p>Candidate rankings and final vote totals for each position.</p>
                </div>
                <a href="{{ route('voter.results.export', $election) }}" class="results-export-button"><i class="bi bi-filetype-pdf" aria-hidden="true"></i> Download PDF</a>
            </div>

            <div class="results-public-summary">
                <span class="results-summary-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                <div><strong>{{ number_format($receiptCount) }} confirmed ballot{{ $receiptCount === 1 ? '' : 's' }}</strong><span>Published aggregate totals; individual ballot choices remain private.</span></div>
            </div>

            @foreach($positionStats as $stat)
                @include('results.position-ranking', ['stat' => $stat])
            @endforeach
        @endif
    </div>
</div>
</x-layouts.app>
