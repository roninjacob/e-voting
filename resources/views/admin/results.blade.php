<x-layouts.app title="Election Results">
<div class="dashboard-topline">
    <span><i class="bi bi-bar-chart" aria-hidden="true"></i> Workspace <span>/</span> Results and recording</span>
    @if($election)
        <div class="results-top-actions">
            <span class="badge-status {{ $election->status === 'published' ? 'badge-published' : 'badge-closed' }}">{{ ucfirst($election->status) }}</span>
            <a href="{{ route('admin.results.export', $election) }}" class="results-export-button"><i class="bi bi-filetype-pdf" aria-hidden="true"></i> Download PDF</a>
        </div>
    @endif
</div>

<div class="page-header">
    <h2>Election Results</h2>
    <div class="election-status-bar"><span>Final vote totals, candidate rankings, and turnout</span></div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <section class="dashboard-panel">
            <div class="dashboard-panel-head">
                <div><h2><i class="bi bi-list-check dashboard-heading-icon me-2" aria-hidden="true"></i>Elections</h2><p>Select a closed or published election.</p></div>
            </div>
            <div class="dashboard-panel-body results-election-list">
                @forelse($elections as $item)
                    @if(in_array($item->status, ['closed', 'published']))
                        <a href="{{ route('admin.results.show', $item) }}" class="results-election-item {{ $election?->id === $item->id ? 'is-active' : '' }}">
                            <strong>{{ $item->title }}</strong>
                            <span>{{ $item->scopeLabel() }} · {{ ucfirst($item->status) }}</span>
                        </a>
                    @else
                        <div class="results-election-item is-disabled">
                            <strong>{{ $item->title }}</strong>
                            <span>Results available after voting closes · {{ ucfirst($item->status) }}</span>
                        </div>
                    @endif
                @empty
                    <p class="dashboard-muted mb-0">No elections found.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="col-lg-8">
        @if(!$election)
            <section class="dashboard-panel"><div class="dashboard-empty"><span class="dashboard-empty-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span><h3>Select an election</h3><p>Choose a closed or published election to review turnout and vote totals.</p></div></section>
        @else
            <div class="dashboard-stats results-summary-stats mb-4">
                <article class="dashboard-stat"><div class="dashboard-stat-top"><span>Eligible voters</span></div><strong>{{ $turnout['eligible'] }}</strong><small>Verified voters in the assigned block</small></article>
                <article class="dashboard-stat"><div class="dashboard-stat-top"><span>Ballots cast</span></div><strong>{{ $turnout['cast'] }}</strong><small>{{ number_format($turnout['percent'], 2) }}% turnout</small></article>
                <article class="dashboard-stat"><div class="dashboard-stat-top"><span>Reconciliation</span></div><strong>{{ $reconciliation ? 'Pass' : 'Review' }}</strong><small>{{ $reconciliation ? 'Totals remain within ballot limits' : 'A position exceeds its maximum possible votes' }}</small></article>
            </div>

            @foreach($positionStats as $stat)
                @include('results.position-ranking', ['stat' => $stat])
            @endforeach
        @endif
    </div>
</div>
</x-layouts.app>
