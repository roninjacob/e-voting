<x-layouts.app title="My Voting Record">
@php
    $totalReceipts = $receipts->count();
    $confirmedReceipts = $receipts->where('status', 'confirmed')->count();
    $publishedResults = $receipts->filter(fn ($receipt) => $receipt->election?->status === 'published')->count();
@endphp

<section class="voting-record-page" aria-labelledby="voting-record-title">
    <div class="records-heading">
        <div>
            <span class="records-eyebrow"><i class="bi bi-shield-check" aria-hidden="true"></i> Voter account</span>
            <h1 id="voting-record-title">My Voting Record</h1>
            <p>Review your ballot receipts and published election results.</p>
        </div>
        <div class="records-privacy-pill"><i class="bi bi-lock-fill" aria-hidden="true"></i> Your selections stay private</div>
    </div>

    <div class="records-summary-grid" aria-label="Voting record summary">
        <article class="records-summary-card">
            <span class="records-summary-icon is-submitted"><i class="bi bi-inbox" aria-hidden="true"></i></span>
            <div><span>Ballots submitted</span><strong>{{ number_format($totalReceipts) }}</strong><small>Your recorded submissions</small></div>
        </article>
        <article class="records-summary-card">
            <span class="records-summary-icon is-confirmed"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
            <div><span>Confirmed receipts</span><strong>{{ number_format($confirmedReceipts) }}</strong><small>Successfully received ballots</small></div>
        </article>
        <article class="records-summary-card">
            <span class="records-summary-icon is-results"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span>
            <div><span>Results available</span><strong>{{ number_format($publishedResults) }}</strong><small>Published for your elections</small></div>
        </article>
    </div>

    <section class="records-panel" aria-labelledby="records-panel-title">
        <div class="records-panel-heading">
            <div class="records-panel-title-icon"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i></div>
            <div>
                <h2 id="records-panel-title">Submission receipts</h2>
                <p>Keep a receipt reference for your records. Candidate choices are never displayed here.</p>
            </div>
            <span class="records-count-badge">{{ $totalReceipts }} {{ \Illuminate\Support\Str::plural('receipt', $totalReceipts) }}</span>
        </div>

        @if($receipts->isNotEmpty())
            <div class="records-table-wrap" role="region" aria-label="Voting submission receipts" tabindex="0">
                <table class="records-table">
                    <thead>
                        <tr>
                            <th scope="col">Election</th>
                            <th scope="col">Scope</th>
                            <th scope="col">Receipt reference</th>
                            <th scope="col">Submitted</th>
                            <th scope="col">Status</th>
                            <th scope="col">Results</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($receipts as $receipt)
                        <tr>
                            <td data-label="Election"><strong class="records-election-title">{{ $receipt->election?->title ?? 'Deleted election' }}</strong></td>
                            <td data-label="Scope"><span class="records-scope">{{ $receipt->election?->scopeLabel() ?? '—' }}</span></td>
                            <td data-label="Receipt reference">
                                <div class="records-reference-cell">
                                    <code>{{ substr($receipt->receipt_reference, 0, 8) }}…</code>
                                    <button type="button" class="records-copy-button" data-copy-reference="{{ $receipt->receipt_reference }}" aria-label="Copy full receipt reference" title="Copy full receipt reference">
                                        <i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>
                                    </button>
                                    <span class="records-copy-feedback" aria-live="polite"></span>
                                </div>
                            </td>
                            <td data-label="Submitted"><time class="records-date" datetime="{{ $receipt->submitted_at?->toIso8601String() }}">{{ $receipt->submitted_at?->format('M d, Y') ?? '—' }}<small>{{ $receipt->submitted_at?->format('g:i A') }}</small></time></td>
                            <td data-label="Status"><span class="records-status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ ucfirst($receipt->status) }}</span></td>
                            <td data-label="Results">
                                @if($receipt->election?->status === 'published')
                                    <a href="{{ route('voter.results.show', $receipt->election) }}" class="records-results-link"><i class="bi bi-bar-chart-line" aria-hidden="true"></i> View results</a>
                                @else
                                    <span class="records-results-pending"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Not published</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="records-empty-state">
                <span class="records-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                <h3>No voting receipts yet</h3>
                <p>Once you submit a ballot, its confirmation receipt will appear here.</p>
                <a href="{{ route('voter.elections') }}" class="records-empty-action"><i class="bi bi-arrow-right-circle" aria-hidden="true"></i> Browse elections</a>
            </div>
        @endif
    </section>
</section>

@push('scripts')
<script>
document.querySelectorAll('.records-copy-button').forEach((button) => {
    button.addEventListener('click', async () => {
        const reference = button.dataset.copyReference;
        const feedback = button.parentElement.querySelector('.records-copy-feedback');
        try {
            await navigator.clipboard.writeText(reference);
            feedback.textContent = 'Copied';
            button.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i><span>Copied</span>';
            button.classList.add('is-copied');
            window.setTimeout(() => {
                button.innerHTML = '<i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span>';
                button.classList.remove('is-copied');
                feedback.textContent = '';
            }, 1800);
        } catch (error) {
            feedback.textContent = 'Copy unavailable';
        }
    });
});
</script>
@endpush
</x-layouts.app>
