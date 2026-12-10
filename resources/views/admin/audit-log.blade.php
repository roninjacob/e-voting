<x-layouts.app title="Audit Log">
@php
    $auditPageActions = $logs->getCollection()->pluck('action')->unique()->sort()->values();
    $latestAuditEvent = $logs->first();
@endphp

<div class="audit-admin-page" role="region" aria-labelledby="auditPageTitle">
    <header class="audit-page-heading">
        <div>
            <span class="audit-eyebrow"><i class="bi bi-shield-lock" aria-hidden="true"></i> System oversight</span>
            <h1 id="auditPageTitle">Audit log</h1>
            <p>A chronological record of security-relevant activity in the election system.</p>
        </div>
        <span class="audit-privacy-pill"><i class="bi bi-incognito" aria-hidden="true"></i> Ballot selections stay private</span>
    </header>

    <section class="audit-summary-grid" aria-label="Audit log summary">
        <article class="audit-summary-card">
            <span class="audit-summary-icon"><i class="bi bi-journal-check" aria-hidden="true"></i></span>
            <div><span>Total recorded events</span><strong>{{ number_format($logs->total()) }}</strong><small>Across all pages</small></div>
        </article>
        <article class="audit-summary-card is-current">
            <span class="audit-summary-icon"><i class="bi bi-list-ul" aria-hidden="true"></i></span>
            <div><span>Events on this page</span><strong>{{ $logs->count() }}</strong><small>Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ number_format($logs->total()) }}</small></div>
        </article>
        <article class="audit-summary-card is-types">
            <span class="audit-summary-icon"><i class="bi bi-tags" aria-hidden="true"></i></span>
            <div><span>Action types</span><strong>{{ $auditPageActions->count() }}</strong><small>On the current page</small></div>
        </article>
        <article class="audit-summary-card is-recent">
            <span class="audit-summary-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
            <div><span>Latest event</span><strong>{{ $latestAuditEvent?->created_at?->format('g:i A') ?? '—' }}</strong><small>{{ $latestAuditEvent?->created_at?->format('M d, Y') ?? 'No activity yet' }}</small></div>
        </article>
    </section>

    <section class="audit-list-panel" aria-labelledby="auditEventsTitle">
        <div class="audit-list-heading">
            <div><span class="audit-eyebrow">Traceable system activity</span><h2 id="auditEventsTitle">Recent events</h2><p>Newest activity appears first. Search and action filters apply to this page.</p></div>
            <span class="audit-total-pill"><i class="bi bi-database-check" aria-hidden="true"></i> {{ number_format($logs->total()) }} total events</span>
        </div>

        <div class="audit-filter-toolbar">
            <label class="audit-search-field" for="auditSearch">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="auditSearch" placeholder="Search actor, election, details, or IP…" autocomplete="off">
            </label>
            <label class="audit-action-filter" for="auditActionFilter">
                <span>Action</span>
                <select id="auditActionFilter" class="form-control">
                    <option value="">All actions on this page</option>
                    @foreach($auditPageActions as $action)
                        <option value="{{ $action }}">{{ str($action)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="audit-table-viewport" tabindex="0" aria-label="Audit events table; scroll within this area to see all columns">
            <table class="audit-table">
                <thead><tr><th scope="col">Time</th><th scope="col">Action</th><th scope="col">Election</th><th scope="col">Actor</th><th scope="col">Details</th><th scope="col">IP address</th></tr></thead>
                <tbody id="auditTableBody">
                @forelse($logs as $log)
                    @php
                        $actionLabel = str($log->action)->replace('_', ' ')->title();
                        $actionTone = match (true) {
                            str_starts_with($log->action, 'ballot_') => 'is-ballot',
                            str_contains($log->action, 'results') => 'is-results',
                            str_starts_with($log->action, 'student_') => 'is-student',
                            str_starts_with($log->action, 'election_') => 'is-election',
                            default => 'is-neutral',
                        };
                    @endphp
                    <tr class="audit-event-row" data-action="{{ $log->action }}">
                        <td><div class="audit-time-cell"><strong>{{ $log->created_at?->format('M d, Y') ?? '—' }}</strong><span>{{ $log->created_at?->format('g:i:s A') ?? 'Time unavailable' }}</span></div></td>
                        <td><span class="audit-action-badge {{ $actionTone }}"><i class="bi bi-dot" aria-hidden="true"></i>{{ $actionLabel }}</span></td>
                        <td><div class="audit-election-cell"><span class="audit-cell-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span><strong>{{ $log->election?->title ?? 'System event' }}</strong></div></td>
                        <td><div class="audit-actor-cell"><span class="audit-actor-avatar" aria-hidden="true">@if($log->actor?->profile_photo_path)<img src="{{ $log->actor->profilePhotoUrl() }}" alt="" loading="lazy">@else{{ strtoupper(substr($log->actor?->name ?? 'S', 0, 1)) }}@endif</span><div><strong>{{ $log->actor?->name ?? 'System' }}</strong><small>{{ $log->actor_role ? ucfirst($log->actor_role) : 'Automated' }}</small></div></div></td>
                        <td>
                            @if(is_array($log->metadata) && count($log->metadata))
                                <div class="audit-metadata-list">
                                    @foreach($log->metadata as $key => $value)
                                        @php
                                            $displayValue = is_scalar($value)
                                                ? (string) $value
                                                : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                                        @endphp
                                        <span class="audit-metadata-chip"><small>{{ str((string) $key)->replace('_', ' ')->title() }}</small><strong>{{ $displayValue ?: '—' }}</strong></span>
                                    @endforeach
                                </div>
                            @else
                                <span class="audit-no-details">No additional details</span>
                            @endif
                        </td>
                        <td><span class="audit-ip-address">{{ $log->ip_address ?? '—' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="audit-empty-state"><span><i class="bi bi-journal-x" aria-hidden="true"></i></span><strong>No audit events yet</strong><small>System activity will appear here as it is recorded.</small></td></tr>
                @endforelse
                    <tr id="auditNoMatches" hidden><td colspan="6" class="audit-empty-state"><span><i class="bi bi-search" aria-hidden="true"></i></span><strong>No matching events</strong><small>Try another search or choose a different action.</small></td></tr>
                </tbody>
            </table>
        </div>

        <div class="audit-table-footer">
            <span><i class="bi bi-info-circle" aria-hidden="true"></i> Ballot choices are never included in this log.</span>
            <strong><span id="auditVisibleCount">{{ $logs->count() }}</span> shown on page</strong>
        </div>
        @if($logs->hasPages())
            @php
                $auditPageStart = max(1, $logs->currentPage() - 2);
                $auditPageEnd = min($logs->lastPage(), $logs->currentPage() + 2);
            @endphp
            <nav class="audit-pagination" aria-label="Audit log pages">
                <span class="audit-pagination-summary">Showing <strong>{{ $logs->firstItem() }}</strong> to <strong>{{ $logs->lastItem() }}</strong> of <strong>{{ number_format($logs->total()) }}</strong> results</span>
                <div class="audit-pagination-controls">
                    @if($logs->onFirstPage())
                        <span class="audit-page-link is-disabled" aria-disabled="true"><i class="bi bi-chevron-left" aria-hidden="true"></i><span>Previous</span></span>
                    @else
                        <a class="audit-page-link" href="{{ $logs->withQueryString()->url($logs->currentPage() - 1) }}" rel="prev"><i class="bi bi-chevron-left" aria-hidden="true"></i><span>Previous</span></a>
                    @endif
                    @for($pageNumber = $auditPageStart; $pageNumber <= $auditPageEnd; $pageNumber++)
                        @if($pageNumber === $logs->currentPage())
                            <span class="audit-page-link is-current" aria-current="page">{{ $pageNumber }}</span>
                        @else
                            <a class="audit-page-link" href="{{ $logs->withQueryString()->url($pageNumber) }}" aria-label="Go to page {{ $pageNumber }}">{{ $pageNumber }}</a>
                        @endif
                    @endfor
                    @if($logs->hasMorePages())
                        <a class="audit-page-link" href="{{ $logs->withQueryString()->url($logs->currentPage() + 1) }}" rel="next"><span>Next</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    @else
                        <span class="audit-page-link is-disabled" aria-disabled="true"><span>Next</span><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                    @endif
                </div>
            </nav>
        @endif
    </section>
</div>

@push('scripts')
<script>
    (() => {
        const search = document.getElementById('auditSearch');
        const actionFilter = document.getElementById('auditActionFilter');
        const rows = [...document.querySelectorAll('.audit-event-row')];
        const visibleCount = document.getElementById('auditVisibleCount');
        const noMatches = document.getElementById('auditNoMatches');

        function filterAuditEvents() {
            const query = (search?.value || '').trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesText = row.innerText.toLocaleLowerCase().includes(query);
                const matchesAction = !actionFilter?.value || row.dataset.action === actionFilter.value;
                const show = matchesText && matchesAction;
                row.hidden = !show;
                if (show) visible++;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (noMatches) noMatches.hidden = visible !== 0 || rows.length === 0;
        }

        search?.addEventListener('input', filterAuditEvents);
        actionFilter?.addEventListener('change', filterAuditEvents);
        filterAuditEvents();
    })();
</script>
@endpush
</x-layouts.app>
