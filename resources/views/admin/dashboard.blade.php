<x-layouts.app title="Election Overview">
@php
    $statusClasses = ['draft'=>'badge-draft','configured'=>'badge-configured','open'=>'badge-open','closed'=>'badge-closed','published'=>'badge-published'];
    $statusOrder = ['draft', 'configured', 'open', 'closed', 'published'];
    $openCount = $elections->filter(fn ($election) => $election->isOpenForVoting())->count();
    $statusCards = [
        ['label' => 'Total elections', 'value' => $elections->count(), 'icon' => 'bi-stack', 'tone' => 'teal', 'note' => 'Across all blocks'],
        ['label' => 'Open for voting', 'value' => $openCount, 'icon' => 'bi-broadcast', 'tone' => 'green', 'note' => 'Accepting ballots'],
        ['label' => 'In draft', 'value' => $elections->where('status','draft')->count(), 'icon' => 'bi-pencil-square', 'tone' => 'amber', 'note' => 'Being prepared'],
        ['label' => 'Vote receipts', 'value' => $receiptCount, 'icon' => 'bi-patch-check', 'tone' => 'blue', 'note' => 'Ballots submitted'],
    ];
    $spotlightIsLive = $activeElection && $spotlightElection?->is($activeElection);
    $spotlightEligible = (int) ($spotlightElection?->eligibilities_count ?? 0);
    $spotlightBallots = (int) ($spotlightElection?->confirmed_vote_receipts_count ?? 0);
    $spotlightTurnout = $spotlightEligible > 0 ? round(($spotlightBallots / $spotlightEligible) * 100, 1) : 0;
    $firstName = explode(' ', trim(auth()->user()->name))[0];
    $dashboardDate = now()->timezone('Asia/Manila');
@endphp

<div class="dashboard-topline">
    <span><i class="bi bi-grid" aria-hidden="true"></i> Workspace <span>/</span> Election overview</span>
    <time datetime="{{ $dashboardDate->format('Y-m-d') }}">{{ $dashboardDate->format('M d, Y') }}</time>
</div>

<section class="dashboard-hero">
    <div class="dashboard-hero-content">
        <span class="dashboard-eyebrow">CICS E-VOTING · ADMIN WORKSPACE</span>
        <h1>Welcome back, <em>{{ $firstName }}.</em></h1>
        <p>Manage elections, student approvals, and voting activity from one place.</p>
        <span class="dashboard-live-pill">
            <span class="{{ $openCount > 0 ? 'is-live' : '' }}" aria-hidden="true"></span>
            {{ $openCount > 0 ? $openCount . ' election' . ($openCount > 1 ? 's' : '') . ' open for voting' : 'No elections currently open' }}
        </span>
    </div>
    <div class="dashboard-hero-actions">
        <a class="dashboard-button" href="{{ route('admin.elections.index') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> New election</a>
        <a class="dashboard-button dashboard-button--outline" href="{{ route('admin.elections.index') }}">Manage elections <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</section>

<div class="dashboard-stats">
    @foreach ($statusCards as $card)
    <article class="dashboard-stat">
        <div class="dashboard-stat-top">
            <span>{{ $card['label'] }}</span>
            <span class="dashboard-icon dashboard-icon--{{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}" aria-hidden="true"></i></span>
        </div>
        <strong>{{ number_format((int) $card['value']) }}</strong><small>{{ $card['note'] }}</small>
    </article>
    @endforeach
</div>

<section class="admin-overview-feature-grid" aria-label="Election spotlight and election history">
    <article class="admin-active-election-card" aria-labelledby="adminActiveElectionTitle">
        <div class="admin-feature-heading">
            <span class="admin-feature-icon"><i class="bi bi-megaphone" aria-hidden="true"></i></span>
            <div><span class="dashboard-eyebrow">Election spotlight</span><h2 id="adminActiveElectionTitle">{{ $spotlightIsLive ? 'Voting is in progress' : ($spotlightElection ? 'Election at a glance' : 'No active election') }}</h2></div>
            @if($spotlightElection)
                <span class="admin-spotlight-status {{ $spotlightIsLive ? 'is-live' : '' }}"><i class="bi {{ $spotlightIsLive ? 'bi-broadcast' : 'bi-calendar-event' }}" aria-hidden="true"></i>{{ $spotlightIsLive ? 'Open now' : ucfirst($spotlightElection->status) }}</span>
            @endif
        </div>
        @if($spotlightElection)
            <div class="admin-spotlight-main">
                <div class="admin-spotlight-title-row">
                    <div><h3>{{ $spotlightElection->title }}</h3><span>{{ $spotlightElection->scopeLabel() }}</span></div>
                    <a class="admin-spotlight-link" href="{{ route('admin.elections.index') }}" aria-label="Manage {{ $spotlightElection->title }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
                <div class="admin-spotlight-schedule">
                    <div><span><i class="bi bi-play-circle" aria-hidden="true"></i> Starts</span><strong>{{ $spotlightElection->starts_at?->format('M d · g:i A') ?? 'Not scheduled' }}</strong></div>
                    <div><span><i class="bi bi-stop-circle" aria-hidden="true"></i> Ends</span><strong>{{ $spotlightElection->ends_at?->format('M d · g:i A') ?? 'Not scheduled' }}</strong></div>
                    @if($spotlightIsLive && $spotlightElection->ends_at)
                        <div class="admin-spotlight-countdown"><span><i class="bi bi-hourglass-split" aria-hidden="true"></i> Closes</span><strong>{{ $spotlightElection->ends_at->diffForHumans() }}</strong></div>
                    @endif
                </div>
                @if($spotlightIsLive)
                    <div class="admin-turnout-summary">
                        <div class="admin-turnout-summary-top"><span>Voter turnout</span><strong>{{ $spotlightTurnout }}%</strong></div>
                        <div class="admin-turnout-progress" role="progressbar" aria-label="Voter turnout" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $spotlightTurnout) }}"><span style="width:{{ min(100, $spotlightTurnout) }}%"></span></div>
                        <div class="admin-turnout-caption"><strong>{{ number_format($spotlightBallots) }}</strong> of <strong>{{ number_format($spotlightEligible) }}</strong> eligible voters have submitted a ballot</div>
                    </div>
                @else
                    <div class="admin-spotlight-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>{{ $spotlightElection->status === 'configured' ? 'Election is configured. Open voting when the scheduled period begins.' : 'Finish positions and candidates to prepare this election.' }}</span></div>
                @endif
            </div>
        @else
            <div class="admin-spotlight-empty"><p>Create an election to see its schedule and voting progress here.</p><a href="{{ route('admin.elections.index') }}" class="dashboard-button"><i class="bi bi-plus-lg" aria-hidden="true"></i> Create election</a></div>
        @endif
    </article>

    <article class="admin-turnout-chart-card" aria-labelledby="adminElectionHistoryTitle">
        <div class="admin-feature-heading">
            <span class="admin-feature-icon is-chart"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
            <div><span class="dashboard-eyebrow">Past and current elections</span><h2 id="adminElectionHistoryTitle">Election history</h2></div>
            <span class="admin-chart-count-pill">{{ $electionHistory->count() }} shown</span>
        </div>
        @if($electionHistory->isNotEmpty())
            <p class="admin-chart-context">{{ number_format($historyBallotTotal) }} confirmed {{ \Illuminate\Support\Str::plural('ballot', $historyBallotTotal) }} across recent elections</p>
            <div class="admin-election-history" role="list" aria-label="Recent election ballot history">
                @foreach($electionHistory as $historyElection)
                    @php
                        $historyBallots = (int) $historyElection->confirmed_vote_receipts_count;
                        $barWidth = $historyBallots > 0 ? max(5, (int) round(($historyBallots / $historyMaxBallots) * 100)) : 0;
                        $canViewHistoryResults = in_array($historyElection->status, ['closed', 'published'], true);
                    @endphp
                    <div class="admin-election-history-row" role="listitem">
                        <div class="admin-election-history-main">
                            <div class="admin-election-history-title">
                                @if($canViewHistoryResults)
                                    <a href="{{ route('admin.results.show', $historyElection) }}">{{ $historyElection->title }}</a>
                                @else
                                    <strong>{{ $historyElection->title }}</strong>
                                @endif
                                <span class="badge-status {{ $statusClasses[$historyElection->status] ?? 'badge-draft' }}">{{ ucfirst($historyElection->status) }}</span>
                            </div>
                            <div class="admin-election-history-meta"><span>{{ $historyElection->scopeLabel() }}</span><span>{{ $historyElection->ends_at?->format('M d, Y') ?? 'Not scheduled' }}</span></div>
                            <div class="admin-election-history-track" role="img" aria-label="{{ $historyBallots }} confirmed {{ \Illuminate\Support\Str::plural('ballot', $historyBallots) }}" title="{{ $historyBallots }} confirmed {{ \Illuminate\Support\Str::plural('ballot', $historyBallots) }}"><span style="width:{{ $barWidth }}%"></span></div>
                        </div>
                        <div class="admin-election-history-total"><strong>{{ number_format($historyBallots) }}</strong><small>{{ \Illuminate\Support\Str::plural('ballot', $historyBallots) }}</small></div>
                    </div>
                @endforeach
            </div>
            <div class="admin-chart-footnote"><span><i class="bi bi-shield-check" aria-hidden="true"></i> Confirmed totals only. Individual ballots and candidate choices stay private.</span><a href="{{ route('admin.results.index') }}">View all results <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
        @else
            <div class="admin-chart-empty"><span><i class="bi bi-clock-history" aria-hidden="true"></i></span><strong>No election history yet</strong><small>Election and ballot activity will appear here after an election is created.</small></div>
        @endif
    </article>
</section>

<section class="admin-lifecycle-panel" aria-labelledby="adminLifecycleTitle">
    <div class="admin-lifecycle-heading"><div><span class="dashboard-eyebrow">Election workflow</span><h2 id="adminLifecycleTitle">Lifecycle overview</h2></div><a href="{{ route('admin.elections.index') }}">Manage all <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
    <ol class="admin-lifecycle-steps">
        @foreach($statusOrder as $index => $stage)
            <li class="admin-lifecycle-step stage-{{ $stage }}">
                <span class="admin-lifecycle-marker"><i class="bi {{ ['bi-pencil-square','bi-check2-circle','bi-broadcast','bi-lock','bi-megaphone'][$index] }}" aria-hidden="true"></i></span>
                @if(!$loop->last)<span class="admin-lifecycle-connector" aria-hidden="true"></span>@endif
                <span class="admin-lifecycle-copy"><strong>{{ ucfirst($stage) }}</strong><small>{{ $lifecycleCounts->get($stage, 0) }} {{ \Illuminate\Support\Str::plural('election', $lifecycleCounts->get($stage, 0)) }}</small></span>
            </li>
        @endforeach
    </ol>
</section>

<div class="dashboard-columns">
    <div class="dashboard-stack">
        <section class="dashboard-panel" aria-labelledby="recent-elections-heading">
            <div class="dashboard-panel-head">
                <div><h2 id="recent-elections-heading">Recent elections</h2><p>A quick look at your latest election activity.</p></div>
                <a class="dashboard-text-link" href="{{ route('admin.elections.index') }}">View all <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
            @if ($elections->isEmpty())
            <div class="dashboard-empty">
                <span class="dashboard-empty-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span>
                <h3>Your first election starts here.</h3>
                <p>Create an election to bring your campus community together.</p>
                <a class="dashboard-button" href="{{ route('admin.elections.index') }}">Create an election <i class="bi bi-plus-lg" aria-hidden="true"></i></a>
            </div>
            @else
            <div class="dashboard-table-scroll">
                <table class="dashboard-table">
                    <caption class="visually-hidden">The six most recently created elections</caption>
                    <thead><tr><th scope="col">Election</th><th scope="col">Scope</th><th scope="col">Status</th><th scope="col">Voting period</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach ($elections->take(6) as $el)
                    @php
                        $statusClass = $statusClasses[$el->status] ?? 'badge-draft';
                        $currentStageIndex = array_search($el->status, $statusOrder, true);
                    @endphp
                    <tr>
                        <td><div class="dashboard-election-title"><span class="dashboard-table-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span><div><strong>{{ $el->title }}</strong><small>{{ $el->created_at?->format('M d, Y') }}</small></div></div></td>
                        <td><span class="dashboard-block-pill">{{ $el->scopeLabel() }}</span></td>
                        <td><span class="badge-status {{ $statusClass }}">{{ ucfirst($el->status) }}</span><div class="admin-row-stage" aria-label="Election stage {{ $currentStageIndex + 1 }} of {{ count($statusOrder) }}">@foreach($statusOrder as $stageIndex => $stage)<span class="{{ $stageIndex <= $currentStageIndex ? 'is-reached' : '' }} {{ $stageIndex === $currentStageIndex ? 'is-current' : '' }}" title="{{ ucfirst($stage) }}"></span>@endforeach</div></td>
                        <td><div class="admin-table-period"><strong>{{ $el->starts_at?->format('M d, Y') ?? 'Not scheduled' }}</strong><span>{{ $el->starts_at?->format('g:i A') ?? '-' }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $el->ends_at?->format('g:i A') ?? '-' }}</span></div></td>
                        <td><a href="{{ route('admin.positions.index', $el) }}" class="dashboard-icon-link" aria-label="Manage {{ $el->title }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="activity-heading">
            <div class="dashboard-panel-head">
                <div><h2 id="activity-heading">Latest activity</h2><p>Recent updates from your election workspace.</p></div>
                <span class="dashboard-soft-label"><i class="bi bi-clock-history" aria-hidden="true"></i> Status history</span>
            </div>
            <div class="dashboard-panel-body admin-activity-scroll" role="region" aria-label="Latest election activity" tabindex="0">
                @if ($recentLogs->isEmpty())
                <div class="dashboard-inline-empty"><i class="bi bi-clock-history" aria-hidden="true"></i><div><strong>A fresh start.</strong><p>Election status updates will appear here.</p></div></div>
                @else
                <ol class="dashboard-timeline">
                    @foreach ($recentLogs as $log)
                    <li>
                        <span class="dashboard-timeline-dot{{ $log->to_status === 'open' ? ' is-live' : '' }}" aria-hidden="true"></span>
                        <div>
                            <p><span class="dashboard-timeline-actor"><span class="dashboard-timeline-avatar" aria-hidden="true">@if($log->changedBy?->profile_photo_path)<img src="{{ $log->changedBy->profilePhotoUrl() }}" alt="" loading="lazy">@else{{ strtoupper(substr($log->changedBy?->name ?? 'S', 0, 1)) }}@endif</span><strong>{{ $log->changedBy?->name ?? 'System' }}</strong></span> moved <strong>{{ $log->election?->title }}</strong> to <span class="badge-status {{ $statusClasses[$log->to_status] ?? 'badge-draft' }}">{{ ucfirst($log->to_status) }}</span></p>
                            <time datetime="{{ $log->changed_at }}">{{ \Carbon\Carbon::parse($log->changed_at)->diffForHumans() }}</time>
                        </div>
                    </li>
                    @endforeach
                </ol>
                @endif
            </div>
        </section>
    </div>

    <aside class="dashboard-stack admin-dashboard-rail" aria-label="Election administration shortcuts">
        <section class="dashboard-panel admin-approval-card">
            <div class="dashboard-panel-head">
                <div><span class="dashboard-eyebrow">VOTER ACCESS</span><h2>Student approvals</h2><p>Review new student accounts before they can sign in.</p></div>
            </div>
            <div class="dashboard-panel-body">
                <div class="admin-pending-count"><strong>{{ number_format($pendingStudentCount) }}</strong><span>pending student{{ $pendingStudentCount === 1 ? '' : 's' }}</span></div>
                <a class="dashboard-button" href="{{ route('admin.students.index') }}">Review students <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </section>

        <section class="dashboard-panel admin-quick-links">
            <div class="dashboard-panel-head"><div><h2>Quick access</h2><p>Common election tasks.</p></div></div>
            <div class="dashboard-panel-body">
                <a href="{{ route('admin.elections.index') }}"><i class="bi bi-plus-square" aria-hidden="true"></i><span><strong>Manage elections</strong><small>Create, schedule, and freeze ballots.</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <a href="{{ route('admin.blocks.index') }}"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span><strong>Manage blocks</strong><small>Review CICS year and semester blocks.</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <a href="{{ route('admin.audit-log.index') }}"><i class="bi bi-journal-text" aria-hidden="true"></i><span><strong>Audit log</strong><small>Check recorded election changes.</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </aside>
</div>
</x-layouts.app>
