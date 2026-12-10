<x-layouts.app title="Manage Blocks">
<div class="blocks-admin-page">
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2>Manage Blocks</h2>
        <div class="election-status-bar"><span>Organize CICS sections by year, semester, and major.</span></div>
    </div>
    <button type="button" class="dashboard-button" onclick="openAddBlockModal()">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Block
    </button>
</div>

@if ($errors->any())
<div class="alert alert-danger" role="alert">
    <strong>Please check the block details.</strong>
    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

@php
    $totalAssignedStudents = (int) $blocks->sum('users_count');
    $lockedBlockCount = $blocks->filter(fn ($block) => $block->locked_elections_count > 0 || $block->election_eligibilities_count > 0)->count();
    $editableBlockCount = max(0, $blocks->count() - $lockedBlockCount);
@endphp

<section class="blocks-summary-grid" aria-label="Block summary">
    <article class="blocks-summary-card">
        <span class="blocks-summary-icon"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span>
        <div><span>Total blocks</span><strong>{{ number_format($blocks->count()) }}</strong><small>Across all CICS year levels</small></div>
    </article>
    <article class="blocks-summary-card">
        <span class="blocks-summary-icon is-students"><i class="bi bi-people" aria-hidden="true"></i></span>
        <div><span>Assigned students</span><strong>{{ number_format($totalAssignedStudents) }}</strong><small>Registered accounts in these blocks</small></div>
    </article>
    <article class="blocks-summary-card">
        <span class="blocks-summary-icon is-locked"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
        <div><span>Editable blocks</span><strong>{{ number_format($editableBlockCount) }}</strong><small>Not yet linked to a configured election</small></div>
    </article>
</section>

<section class="blocks-list-panel" aria-labelledby="blocks-list-heading">
    <header class="blocks-list-heading">
        <div>
            <span class="blocks-list-eyebrow">CICS DIRECTORY</span>
            <h3 id="blocks-list-heading">Block directory</h3>
            <p>Search or filter the list to find a student block.</p>
        </div>
        <span class="blocks-result-count" id="blocksResultCount" aria-live="polite">{{ $blocks->count() }} blocks</span>
    </header>

    <div class="blocks-filter-toolbar">
        <label class="blocks-search-field">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="visually-hidden">Search blocks</span>
            <input type="search" id="blocksSearch" placeholder="Search section or major..." autocomplete="off">
        </label>
        <label class="blocks-filter-field"><span class="visually-hidden">Filter by year</span>
            <select id="blocksYearFilter" class="form-control"><option value="">All years</option><option value="1">1st Year</option><option value="2">2nd Year</option><option value="3">3rd Year</option><option value="4">4th Year</option></select>
        </label>
        <label class="blocks-filter-field"><span class="visually-hidden">Filter by semester</span>
            <select id="blocksSemesterFilter" class="form-control"><option value="">All semesters</option><option value="1">Semester 1</option><option value="2">Semester 2</option><option value="3">Trimester</option></select>
        </label>
        <label class="blocks-filter-field"><span class="visually-hidden">Filter by major</span>
            <select id="blocksMajorFilter" class="form-control"><option value="">All majors</option><option value="none">No major</option><option value="NT">Network Technology</option><option value="BA">Business Analytics</option></select>
        </label>
        <button type="button" class="blocks-clear-filters" id="blocksClearFilters"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Clear</button>
    </div>

    <div class="blocks-table-viewport" tabindex="0" role="region" aria-label="Scrollable block directory">
        <table class="blocks-table">
            <thead><tr><th scope="col">Section</th><th scope="col">Year</th><th scope="col">Semester</th><th scope="col">Major</th><th scope="col">Students</th><th scope="col">Actions</th></tr></thead>
            <tbody id="blocksTableBody">
            @forelse($blocks as $b)
                @php($blockLocked = $b->locked_elections_count > 0 || $b->election_eligibilities_count > 0)
                <tr data-block-row data-search="{{ strtolower('BSIT '.$b->section.' '.($b->majorName() ?? '')) }}" data-year="{{ $b->year_level }}" data-semester="{{ $b->semester }}" data-major="{{ $b->track ?: 'none' }}">
                    <td><span class="blocks-section-code">{{ $b->section }}</span><span class="blocks-program-code">BSIT</span></td>
                    <td><span class="blocks-year-badge">{{ $b->yearLabel() }}</span></td>
                    <td>{{ $b->semester === 3 ? 'Trimester' : 'Semester '.$b->semester }}</td>
                    <td>
                        @if($b->track)
                            <span class="blocks-major-badge blocks-major-badge--{{ strtolower($b->track) }}">{{ $b->track === 'NT' ? 'Network Technology' : 'Business Analytics' }}</span>
                        @else
                            <span class="blocks-no-major">No major</span>
                        @endif
                    </td>
                    <td><span class="blocks-student-count"><i class="bi bi-people" aria-hidden="true"></i>{{ number_format($b->users_count) }}</span></td>
                    <td>
                        <div class="block-row-actions">
                            <button type="button" class="btn-sm-icon" title="{{ $blockLocked ? 'Block details are locked because the block is linked to an election.' : 'Edit block' }}" aria-label="Edit block BSIT {{ $b->section }}" {{ $blockLocked ? 'disabled' : '' }}
                                data-block-url="{{ route('admin.blocks.update', $b) }}" data-year="{{ $b->year_level }}" data-semester="{{ $b->semester }}"
                                data-block-number="{{ substr($b->section, -2) }}" data-track="{{ $b->track }}" onclick="openEditBlockModal(this)">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.blocks.destroy', $b) }}" data-confirm-title="Remove block?" data-confirm-message="{{ 'Remove block BSIT '.$b->section.'?' }}" data-confirm-accept="Remove block" data-confirm-variant="danger" data-confirm-eyebrow="Permanent action">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm-icon danger" title="Remove block BSIT {{ $b->section }}" aria-label="Remove block BSIT {{ $b->section }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        </div>
                        @if($blockLocked)<small class="block-locked-note">Election-linked</small>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="blocks-empty-row">No blocks found.</td></tr>
            @endforelse
                <tr id="blocksFilterEmpty" hidden><td colspan="6" class="blocks-empty-row">No blocks match these filters.</td></tr>
            </tbody>
        </table>
    </div>
</section>
</div>

<div id="blockModal" class="block-modal" aria-hidden="true" onclick="if(event.target === this) closeBlockModal()">
    <section class="block-modal-card" role="dialog" aria-modal="true" aria-labelledby="blockModalTitle">
        <div class="block-modal-heading">
            <div><span>BLOCK MANAGEMENT</span><h3 id="blockModalTitle">Add New Block</h3></div>
            <button type="button" class="btn-sm-icon" aria-label="Close" onclick="closeBlockModal()"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
        <form id="blockForm" method="POST" action="{{ route('admin.blocks.store') }}" data-store-url="{{ route('admin.blocks.store') }}">
            @csrf
            <input type="hidden" name="_method" id="blockMethod" value="PUT" disabled>
            <input type="hidden" name="program" value="BSIT">
            <div class="block-form-grid">
                <div>
                    <label for="blockYear">Year level</label>
                    <select name="year_level" id="blockYear" class="form-control" required>
                        <option value="">Select year</option><option value="1">1st Year</option><option value="2">2nd Year</option><option value="3">3rd Year</option><option value="4">4th Year</option>
                    </select>
                </div>
                <div>
                    <label for="blockSemester">Semester</label>
                    <select name="semester" id="blockSemester" class="form-control" required>
                        <option value="">Select semester</option><option value="1">Semester 1</option><option value="2">Semester 2</option><option value="3">Trimester</option>
                    </select>
                </div>
                <div>
                    <label for="blockNumber">Block number</label>
                    <select name="block_number" id="blockNumber" class="form-control" required>
                        <option value="">Select block</option><option value="1">01</option><option value="2">02</option><option value="3">03</option><option value="4">04</option><option value="5">05</option>
                    </select>
                </div>
                <div id="blockTrackGroup" hidden>
                    <label for="blockTrack">Major</label>
                    <select name="track" id="blockTrack" class="form-control">
                        <option value="">Select major</option><option value="NT">Network Technology (NT)</option><option value="BA">Business Analytics (BA)</option>
                    </select>
                </div>
            </div>
            <div id="blockCodePreview" class="block-code-preview" aria-live="polite">Block code will appear here.</div>
            <div class="block-modal-actions">
                <button type="button" class="btn btn-outline-secondary" onclick="closeBlockModal()">Cancel</button>
                <button type="submit" class="dashboard-button"><i class="bi bi-check-lg" aria-hidden="true"></i> <span id="blockSubmitLabel">Add block</span></button>
            </div>
        </form>
    </section>
</div>

<script>
const blockRows = Array.from(document.querySelectorAll('[data-block-row]'));
const blocksSearch = document.getElementById('blocksSearch');
const blocksYearFilter = document.getElementById('blocksYearFilter');
const blocksSemesterFilter = document.getElementById('blocksSemesterFilter');
const blocksMajorFilter = document.getElementById('blocksMajorFilter');

function filterBlockRows() {
    const query = blocksSearch.value.trim().toLowerCase();
    const year = blocksYearFilter.value;
    const semester = blocksSemesterFilter.value;
    const major = blocksMajorFilter.value;
    let visible = 0;

    blockRows.forEach((row) => {
        const matches = (!query || row.dataset.search.includes(query))
            && (!year || row.dataset.year === year)
            && (!semester || row.dataset.semester === semester)
            && (!major || row.dataset.major === major);
        row.hidden = !matches;
        if (matches) visible++;
    });

    document.getElementById('blocksFilterEmpty').hidden = visible > 0 || blockRows.length === 0;
    document.getElementById('blocksResultCount').textContent = visible === blockRows.length
        ? `${visible} block${visible === 1 ? '' : 's'}`
        : `Showing ${visible} of ${blockRows.length} blocks`;
}

[blocksSearch, blocksYearFilter, blocksSemesterFilter, blocksMajorFilter].forEach((field) => {
    field.addEventListener(field === blocksSearch ? 'input' : 'change', filterBlockRows);
});

document.getElementById('blocksClearFilters').addEventListener('click', () => {
    blocksSearch.value = '';
    blocksYearFilter.value = '';
    blocksSemesterFilter.value = '';
    blocksMajorFilter.value = '';
    filterBlockRows();
    blocksSearch.focus();
});

const blockModal = document.getElementById('blockModal');
const blockForm = document.getElementById('blockForm');
const blockMethod = document.getElementById('blockMethod');
const blockYear = document.getElementById('blockYear');
const blockSemester = document.getElementById('blockSemester');
const blockNumber = document.getElementById('blockNumber');
const blockTrack = document.getElementById('blockTrack');

function updateBlockFields() {
    const year = Number(blockYear.value);
    const semester = Number(blockSemester.value);
    const number = Number(blockNumber.value);
    const allowedSemesters = { 1: [1, 2], 2: [1, 2], 3: [1, 2, 3], 4: [1, 2] }[year] || [];

    Array.from(blockSemester.options).forEach((option) => {
        if (!option.value) return;
        option.disabled = !allowedSemesters.includes(Number(option.value));
    });
    if (blockSemester.selectedOptions[0]?.disabled) blockSemester.value = '';

    const needsTrack = year >= 3;
    const trackGroup = document.getElementById('blockTrackGroup');
    trackGroup.hidden = !needsTrack;
    blockTrack.required = needsTrack;
    if (!needsTrack) blockTrack.value = '';

    const ntOption = blockTrack.querySelector('option[value="NT"]');
    ntOption.disabled = year === 4 && semester === 2;
    if (ntOption.disabled && blockTrack.value === 'NT') blockTrack.value = '';

    const code = year && semester && number ? `${year}${semester}${String(number).padStart(2, '0')}` : '';
    document.getElementById('blockCodePreview').textContent = code ? `Block code: BSIT ${code}${blockTrack.value ? `-${blockTrack.value}` : ''}` : 'Block code will appear here.';
}

function openAddBlockModal() {
    blockForm.reset();
    blockForm.action = blockForm.dataset.storeUrl;
    blockMethod.disabled = true;
    document.getElementById('blockModalTitle').textContent = 'Add New Block';
    document.getElementById('blockSubmitLabel').textContent = 'Add block';
    blockModal.style.display = 'flex';
    blockModal.setAttribute('aria-hidden', 'false');
    updateBlockFields();
    blockYear.focus();
}

function openEditBlockModal(button) {
    if (button.disabled) return;
    blockForm.reset();
    blockForm.action = button.dataset.blockUrl;
    blockMethod.disabled = false;
    blockMethod.value = 'PUT';
    blockYear.value = button.dataset.year;
    blockSemester.value = button.dataset.semester;
    blockNumber.value = Number(button.dataset.blockNumber);
    blockTrack.value = button.dataset.track;
    document.getElementById('blockModalTitle').textContent = 'Edit Block';
    document.getElementById('blockSubmitLabel').textContent = 'Save changes';
    blockModal.style.display = 'flex';
    blockModal.setAttribute('aria-hidden', 'false');
    updateBlockFields();
    blockYear.focus();
}

function closeBlockModal() {
    blockModal.style.display = 'none';
    blockModal.setAttribute('aria-hidden', 'true');
}

[blockYear, blockSemester, blockNumber, blockTrack].forEach((field) => field.addEventListener('change', updateBlockFields));
</script>
</x-layouts.app>
