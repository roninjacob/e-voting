<x-layouts.app title="Manage Elections">
@php
    $electionStats = collect($elections)->countBy('status');
    $totalElections = collect($elections)->count();
    $openElections = $electionStats->get('open', 0);
    $setupElections = $electionStats->get('draft', 0) + $electionStats->get('configured', 0);
    $finishedElections = $electionStats->get('closed', 0) + $electionStats->get('published', 0);
    $electionStages = [
        ['key' => 'draft', 'label' => 'Draft', 'note' => 'Being prepared'],
        ['key' => 'configured', 'label' => 'Configured', 'note' => 'Ready to open'],
        ['key' => 'open', 'label' => 'Open', 'note' => 'Accepting ballots'],
        ['key' => 'closed', 'label' => 'Closed', 'note' => 'Voting ended'],
        ['key' => 'published', 'label' => 'Published', 'note' => 'Results available'],
    ];
@endphp

<div class="elections-admin-page" role="region" aria-labelledby="electionsPageTitle">
    <header class="elections-page-heading">
        <div>
            <span class="elections-eyebrow"><i class="bi bi-check2-square" aria-hidden="true"></i> Election workspace</span>
            <h1 id="electionsPageTitle">Manage elections</h1>
            <p>Create elections, prepare candidates, and follow each election through its lifecycle.</p>
        </div>
        <a href="#createElectionCard" class="elections-primary-button" onclick="document.getElementById('createElectionCard').scrollIntoView({behavior:'smooth',block:'center'}); document.getElementById('electionTitle').focus({preventScroll:true}); return false;">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> New election
        </a>
    </header>

    <section class="elections-summary-grid" aria-label="Election summary">
        <article class="elections-summary-card">
            <span class="elections-summary-icon"><i class="bi bi-collection" aria-hidden="true"></i></span>
            <div><span>Total elections</span><strong>{{ $totalElections }}</strong><small>All scopes and stages</small></div>
        </article>
        <article class="elections-summary-card is-open">
            <span class="elections-summary-icon"><i class="bi bi-broadcast" aria-hidden="true"></i></span>
            <div><span>Voting open</span><strong>{{ $openElections }}</strong><small>Accepting ballots now</small></div>
        </article>
        <article class="elections-summary-card is-setup">
            <span class="elections-summary-icon"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
            <div><span>In setup</span><strong>{{ $setupElections }}</strong><small>Draft or ready to open</small></div>
        </article>
        <article class="elections-summary-card is-finished">
            <span class="elections-summary-icon"><i class="bi bi-flag" aria-hidden="true"></i></span>
            <div><span>Finished</span><strong>{{ $finishedElections }}</strong><small>Closed or results published</small></div>
        </article>
    </section>

    <section class="elections-stage-panel" aria-labelledby="electionStageTitle">
        <div class="elections-stage-heading">
            <span class="elections-panel-icon"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span>
            <div>
                <span class="elections-eyebrow">Lifecycle overview</span>
                <h2 id="electionStageTitle">Election status distribution</h2>
                <p>See how elections are moving through each stage.</p>
            </div>
            <span class="elections-stage-total"><strong>{{ $totalElections }}</strong> total</span>
        </div>
        <div class="elections-stage-chart" role="list" aria-label="Elections by status">
            @foreach($electionStages as $stage)
                @php
                    $stageCount = $electionStats->get($stage['key'], 0);
                    $stageWidth = $totalElections > 0 ? round(($stageCount / $totalElections) * 100, 1) : 0;
                @endphp
                <div class="elections-stage-row stage-{{ $stage['key'] }}" role="listitem">
                    <div class="elections-stage-label"><span class="elections-stage-dot" aria-hidden="true"></span><strong>{{ $stage['label'] }}</strong><small>{{ $stage['note'] }}</small></div>
                    <div class="elections-stage-track" role="img" tabindex="0" data-tooltip="{{ $stageCount }} {{ \Illuminate\Support\Str::plural('election', $stageCount) }} · {{ $stageWidth }}% of all elections" aria-label="{{ $stageCount }} {{ \Illuminate\Support\Str::plural('election', $stageCount) }} in {{ $stage['label'] }} status">
                        <span class="elections-stage-fill" style="--stage-width: {{ $stageWidth }}%" title="{{ $stageCount }} {{ \Illuminate\Support\Str::plural('election', $stageCount) }} · {{ $stageWidth }}% of all elections"></span>
                    </div>
                    <strong class="elections-stage-count" tabindex="0" aria-label="{{ $stageCount }} {{ \Illuminate\Support\Str::plural('election', $stageCount) }}: {{ $stageWidth }} percent">{{ $stageCount }}<small>{{ $stageWidth }}%</small></strong>
                </div>
            @endforeach
        </div>
    </section>

    <section class="elections-create-panel" id="createElectionCard" aria-labelledby="createElectionTitle">
        <div class="elections-panel-heading">
            <span class="elections-panel-icon"><i class="bi bi-calendar2-plus" aria-hidden="true"></i></span>
            <div>
                <span class="elections-eyebrow">Start a new workflow</span>
                <h2 id="createElectionTitle">Create a draft election</h2>
                <p>Set its scope and schedule first. You can add positions and candidates before opening voting.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.elections.store') }}" class="elections-create-form">
            @csrf
            <div class="elections-form-field">
                <label for="electionScope">Election scope</label>
                <select class="form-control" name="scope" id="electionScope" required>
                    <option value="block" @selected(old('scope', 'block') === 'block')>Block election</option>
                    <option value="all_cics" @selected(old('scope') === 'all_cics')>Student Council — All CICS</option>
                </select>
            </div>
            <div class="elections-form-field" id="electionBlockField">
                <label for="electionBlock">Block</label>
                <select class="form-control" name="block_id" id="electionBlock">
                    <option value="">— Select block —</option>
                    @foreach($blocks as $block)
                        <option value="{{ $block->id }}" @selected((string) old('block_id') === (string) $block->id)>BSIT {{ $block->section }} — {{ $block->yearLabel() }}, Sem {{ $block->semester }}@if($block->track) — {{ $block->majorName() }}@endif</option>
                    @endforeach
                </select>
            </div>
            <div class="elections-form-field elections-title-field">
                <label for="electionTitle">Election title</label>
                <input class="form-control" id="electionTitle" name="title" value="{{ old('title') }}" placeholder="e.g. CICS Student Council Election" maxlength="160" required>
            </div>
            <div class="elections-form-field">
                <label for="electionStartsAt">Start date and time</label>
                <input class="form-control" id="electionStartsAt" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>
            </div>
            <div class="elections-form-field">
                <label for="electionEndsAt">End date and time</label>
                <input class="form-control" id="electionEndsAt" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required>
            </div>
            <div class="elections-form-action">
                <button type="submit" class="elections-primary-button"><i class="bi bi-plus-circle" aria-hidden="true"></i> Create draft</button>
            </div>
        </form>
        @if($errors->any())
            <div class="elections-validation-message" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Please review the election details and try again.</div>
        @endif
    </section>

    <section class="elections-list-panel" aria-labelledby="electionsListTitle">
        <div class="elections-list-heading">
            <div>
                <span class="elections-eyebrow">Election directory</span>
                <h2 id="electionsListTitle">Your elections</h2>
                <p>Use the actions to manage setup, candidates, voting, and published results.</p>
            </div>
            <span class="elections-count-pill"><strong id="electionsVisibleCount">{{ $totalElections }}</strong> of {{ $totalElections }} shown</span>
        </div>

        <div class="elections-filter-toolbar" role="search">
            <label class="elections-search-box" for="electionSearch">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="electionSearch" placeholder="Search by title or block…" autocomplete="off">
            </label>
            <label class="elections-filter-field" for="electionStatusFilter">
                <span>Status</span>
                <select id="electionStatusFilter" class="form-control">
                    <option value="">All statuses</option>
                    <option value="draft">Draft</option>
                    <option value="configured">Configured</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                    <option value="published">Published</option>
                </select>
            </label>
            <label class="elections-filter-field" for="electionScopeFilter">
                <span>Scope</span>
                <select id="electionScopeFilter" class="form-control">
                    <option value="">All scopes</option>
                    <option value="all_cics">All CICS</option>
                    <option value="block">Block election</option>
                </select>
            </label>
        </div>

        <div class="elections-table-viewport" tabindex="0" aria-label="Election list; scroll within this area to see more elections">
            <table class="elections-table">
                <thead>
                    <tr>
                        <th scope="col">Election</th>
                        <th scope="col">Scope</th>
                        <th scope="col">Voting period</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="elections-actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody id="electionsTableBody">
                @forelse($elections as $el)
                    @php
                        $statusClasses = ['draft'=>'is-draft','configured'=>'is-configured','open'=>'is-open','closed'=>'is-closed','published'=>'is-published'];
                        $statusClass = $statusClasses[$el->status] ?? 'is-draft';
                        $transitionLabels = ['draft'=>'Finish setup','configured'=>'Open voting','open'=>'Close voting','closed'=>'Publish results'];
                        $scopeKey = $el->scope === 'all_cics' ? 'all_cics' : 'block';
                    @endphp
                    <tr class="elections-data-row" data-title="{{ strtolower($el->title) }}" data-scope="{{ $scopeKey }}" data-status="{{ $el->status }}">
                        <td>
                            <div class="elections-title-cell">
                                <span class="elections-row-icon"><i class="bi bi-card-checklist" aria-hidden="true"></i></span>
                                <div><strong>{{ $el->title }}</strong><small>Election #{{ $el->id }}</small></div>
                            </div>
                        </td>
                        <td>
                            <span class="elections-scope-name">{{ $el->scopeLabel() }}</span>
                            @if($el->block)
                                <small class="elections-scope-detail">{{ $el->block->yearLabel() }} · Sem {{ $el->block->semester }}@if($el->block->track) · {{ $el->block->majorName() }}@endif</small>
                            @endif
                        </td>
                        <td>
                            <div class="elections-date-cell"><span><i class="bi bi-calendar-event" aria-hidden="true"></i> {{ $el->starts_at?->format('M d, Y') ?? 'Not set' }}</span><small>{{ $el->starts_at?->format('h:i A') ?? '—' }} <span aria-hidden="true">→</span> {{ $el->ends_at?->format('M d, Y') ?? 'Not set' }} · {{ $el->ends_at?->format('h:i A') ?? '—' }}</small></div>
                        </td>
                        <td><span class="elections-status-badge {{ $statusClass }}"><span aria-hidden="true"></span>{{ ucfirst($el->status) }}</span></td>
                        <td>
                            <div class="elections-row-actions">
                                <a href="{{ route('admin.positions.index', $el) }}" class="elections-action-link" title="Manage positions" aria-label="Manage positions for {{ $el->title }}"><i class="bi bi-diagram-3" aria-hidden="true"></i><span>Positions</span></a>
                                <a href="{{ route('admin.candidates.index', $el) }}" class="elections-action-link" title="Manage candidates" aria-label="Manage candidates for {{ $el->title }}"><i class="bi bi-people" aria-hidden="true"></i><span>Candidates</span></a>
                                @if(in_array($el->status, ['closed', 'published']))
                                    <a href="{{ route('admin.results.show', $el) }}" class="elections-action-link is-results" title="View results" aria-label="View results for {{ $el->title }}"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Results</span></a>
                                @endif
                                @if($el->status !== 'published')
                                    <form method="POST" action="{{ route('admin.elections.transition', $el) }}" data-confirm-title="Advance election?" data-confirm-message="{{ 'Advance '.$el->title.' to the next stage?' }}" data-confirm-accept="Advance" data-confirm-variant="warning">
                                        @csrf
                                        <button type="submit" class="elections-transition-button"><i class="bi bi-arrow-right-circle" aria-hidden="true"></i> {{ $transitionLabels[$el->status] ?? 'Advance' }}</button>
                                    </form>
                                @endif
                                @if(in_array($el->status, ['draft', 'configured']))
                                    <form method="POST" action="{{ route('admin.elections.destroy', $el) }}" data-confirm-title="Delete election?" data-confirm-message="{{ 'Delete '.$el->title.'? This action cannot be undone.' }}" data-confirm-accept="Delete election" data-confirm-variant="danger" data-confirm-eyebrow="Permanent action">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="elections-delete-button" aria-label="Delete {{ $el->title }}" title="Delete election"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="elections-empty-state"><span><i class="bi bi-calendar2-x" aria-hidden="true"></i></span><strong>No elections yet</strong><small>Create a draft above to start setting up an election.</small></td></tr>
                @endforelse
                    <tr id="electionsNoMatches" hidden><td colspan="5" class="elections-empty-state"><span><i class="bi bi-search" aria-hidden="true"></i></span><strong>No matching elections</strong><small>Try changing or clearing your search and filters.</small></td></tr>
                </tbody>
            </table>
        </div>
        <div class="elections-workflow-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span><strong>Workflow:</strong> Complete positions and active candidates while the election is a draft, finish setup, then open voting for the scheduled period. Results are available after voting closes.</span></div>
    </section>
</div>

@push('scripts')
<script>
    (() => {
        const scope = document.getElementById('electionScope');
        const blockField = document.getElementById('electionBlockField');
        const block = document.getElementById('electionBlock');
        const search = document.getElementById('electionSearch');
        const statusFilter = document.getElementById('electionStatusFilter');
        const scopeFilter = document.getElementById('electionScopeFilter');
        const rows = [...document.querySelectorAll('.elections-data-row')];
        const visibleCount = document.getElementById('electionsVisibleCount');
        const noMatches = document.getElementById('electionsNoMatches');

        function updateElectionScope() {
            if (!scope || !blockField || !block) return;
            const isBlockElection = scope.value === 'block';
            blockField.hidden = !isBlockElection;
            block.required = isBlockElection;
            if (!isBlockElection) block.value = '';
        }

        function filterElections() {
            const query = (search?.value || '').trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const matchesText = `${row.dataset.title || ''} ${row.innerText}`.toLocaleLowerCase().includes(query);
                const matchesStatus = !statusFilter?.value || row.dataset.status === statusFilter.value;
                const matchesScope = !scopeFilter?.value || row.dataset.scope === scopeFilter.value;
                const show = matchesText && matchesStatus && matchesScope;
                row.hidden = !show;
                if (show) visible++;
            });
            if (visibleCount) visibleCount.textContent = visible;
            if (noMatches) noMatches.hidden = visible !== 0 || rows.length === 0;
        }

        scope?.addEventListener('change', updateElectionScope);
        search?.addEventListener('input', filterElections);
        statusFilter?.addEventListener('change', filterElections);
        scopeFilter?.addEventListener('change', filterElections);
        updateElectionScope();
        filterElections();
    })();
</script>
@endpush
</x-layouts.app>
