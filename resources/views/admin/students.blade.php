<x-layouts.app title="Manage Students">
<div class="students-admin-page" role="region" aria-labelledby="studentsPageTitle">
    <header class="students-page-heading">
        <div>
            <span class="students-eyebrow"><i class="bi bi-people" aria-hidden="true"></i> Voter administration</span>
            <h1 id="studentsPageTitle">Manage students</h1>
            <p>Review registrations, manage account access, and keep student records up to date.</p>
        </div>
        <span class="students-page-tag"><i class="bi bi-shield-check" aria-hidden="true"></i> Student accounts</span>
    </header>

    <section class="students-summary-grid" aria-label="Student account summary">
        <article class="students-summary-card">
            <span class="students-summary-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
            <div><span>Verified accounts</span><strong>{{ number_format($totalVerifiedCount) }}</strong><small>Approved students · all blocks</small></div>
        </article>
        <article class="students-summary-card is-pending">
            <span class="students-summary-icon"><i class="bi bi-person-clock" aria-hidden="true"></i></span>
            <div><span>Awaiting approval</span><strong>{{ number_format($totalPendingCount) }}</strong><small>Pending registrations · all blocks</small></div>
        </article>
        <article class="students-summary-card is-email">
            <span class="students-summary-icon"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i></span>
            <div><span>Email changes to review</span><strong>{{ number_format($pendingEmailChanges->count()) }}</strong><small>Requests in the selected block view</small></div>
        </article>
    </section>

    <section class="students-toolbar" aria-label="Find students">
        <label class="students-search-field" for="studentSearch">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" id="studentSearch" placeholder="Search student name, ID, or email…" autocomplete="off">
        </label>
        <label class="students-block-filter" for="studentBlockFilter">
            <span>Block</span>
            <select id="studentBlockFilter" onchange="window.location=this.value" class="form-control">
                <option value="{{ route('admin.students.index') }}" {{ $activeBlockId === null ? 'selected' : '' }}>All blocks</option>
                @foreach($allBlocks as $blk)
                    @php
                        $label = 'BSIT '.$blk->section.' — '.$blk->yearLabel().', Sem '.$blk->semester;
                        if ($blk->track) $label .= ' — '.$blk->majorName();
                    @endphp
                    <option value="{{ route('admin.students.index', ['block_id' => $blk->id]) }}" {{ $activeBlockId == $blk->id ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </section>

    <div id="studentsNoSearchResults" class="students-no-search-results" hidden role="status">
        <i class="bi bi-search" aria-hidden="true"></i><span>No students match that search. Try another name, ID, or email.</span>
    </div>

    @if($pendingEmailChanges->isNotEmpty())
    <section class="students-panel students-email-panel" aria-labelledby="studentEmailChangesTitle">
        <div class="students-panel-heading">
            <span class="students-panel-icon is-email"><i class="bi bi-envelope-check" aria-hidden="true"></i></span>
            <div><span class="students-eyebrow">Account updates</span><h2 id="studentEmailChangesTitle">Email change requests</h2><p>Review the verified new address and student identity before approving.</p></div>
            <span class="students-count-badge is-attention">{{ $pendingEmailChanges->count() }} pending</span>
        </div>
        <div class="students-table-viewport" tabindex="0" aria-label="Pending email change requests; scroll within this area to see all columns">
            <table class="students-table">
                <thead><tr><th scope="col">Student</th><th scope="col">Current email</th><th scope="col">Requested email</th><th scope="col">Verified</th><th scope="col">Review</th></tr></thead>
                <tbody>
                @foreach($pendingEmailChanges as $emailChange)
                    @php
                        $emailStudent = $emailChange->user;
                    @endphp
                    <tr class="student-search-row">
                        <td><div class="students-person-cell"><span class="students-avatar" aria-hidden="true">@if($emailStudent?->profile_photo_path)<img src="{{ $emailStudent->profilePhotoUrl() }}" alt="" loading="lazy">@else{{ strtoupper(substr($emailStudent?->name ?? '?', 0, 1)) }}@endif</span><div><strong>{{ $emailStudent?->name ?? 'Unavailable' }}</strong><small>{{ $emailStudent?->student_id ?? 'No student ID' }} · {{ $emailStudent?->block ? 'BSIT '.$emailStudent->block->section : 'No block assigned' }}</small></div></div></td>
                        <td><span class="students-email-text">{{ $emailStudent?->email ?? 'Unavailable' }}</span></td>
                        <td><span class="students-email-text is-requested">{{ $emailChange->new_email }}</span></td>
                        <td><span class="students-verified-date"><i class="bi bi-check-circle" aria-hidden="true"></i>{{ $emailChange->email_verified_at?->format('M d, Y · g:i A') ?? '—' }}</span></td>
                        <td><div class="students-row-actions">
                            <form method="POST" action="{{ route('admin.students.email-changes.approve', $emailChange) }}" data-confirm-title="Approve email change?" data-confirm-message="Approve this email change and send a password-reset link to the new address?" data-confirm-accept="Approve change">
                                @csrf
                                <button type="submit" class="students-action-button is-approve" title="Approve verified email change"><i class="bi bi-check-lg" aria-hidden="true"></i><span>Approve</span></button>
                            </form>
                            <form method="POST" action="{{ route('admin.students.email-changes.reject', $emailChange) }}" data-confirm-title="Reject email change?" data-confirm-message="Reject this email-change request? The account email will stay the same." data-confirm-accept="Reject request" data-confirm-variant="danger">
                                @csrf
                                <button type="submit" class="students-action-button is-reject" title="Reject email change"><i class="bi bi-x-lg" aria-hidden="true"></i><span>Reject</span></button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    @if($pending->isNotEmpty())
    <section class="students-panel students-pending-panel" aria-labelledby="pendingStudentsTitle">
        <div class="students-panel-heading">
            <span class="students-panel-icon is-pending"><i class="bi bi-person-exclamation" aria-hidden="true"></i></span>
            <div><span class="students-eyebrow">Needs review</span><h2 id="pendingStudentsTitle">Pending verification</h2><p>Approve eligible students or reject registrations that should not receive access.</p></div>
            <span class="students-count-badge is-attention">{{ $totalPendingCount }} pending</span>
        </div>
        <div class="students-groups-list">
            @foreach($pending as $blockId => $students)
                @php
                    $block = $students->first()?->block;
                @endphp
                <article class="students-block-group">
                    <div class="students-block-heading">
                        <span class="students-block-icon"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span>
                        <div><strong>@if($block)BSIT {{ $block->section }}@else Unassigned students @endif</strong><small>@if($block){{ $block->yearLabel() }} · Semester {{ $block->semester }}@if($block->track) · {{ $block->majorName() }}@endif @else Block assignment required @endif</small></div>
                        <span class="students-block-count">{{ $students->count() }} to review</span>
                    </div>
                    <div class="students-table-viewport" tabindex="0" aria-label="Pending students in {{ $block ? 'BSIT '.$block->section : 'unassigned block' }}">
                        <table class="students-table">
                            <thead><tr><th scope="col">Student ID</th><th scope="col">Full name</th><th scope="col">School email</th><th scope="col">Registered</th><th scope="col">Review</th></tr></thead>
                            <tbody>
                            @foreach($students as $student)
                                <tr class="student-search-row">
                                    <td><span class="students-id">{{ $student->student_id }}</span></td>
                                    <td><div class="students-person-cell"><span class="students-avatar" aria-hidden="true">@if($student->profile_photo_path)<img src="{{ $student->profilePhotoUrl() }}" alt="" loading="lazy">@else{{ strtoupper(substr($student->name, 0, 1)) }}@endif</span><strong>{{ $student->name }}</strong></div></td>
                                    <td><span class="students-email-text">{{ $student->email }}</span></td>
                                    <td><span class="students-date-text">{{ $student->created_at?->format('M d, Y') ?? '—' }}</span></td>
                                    <td><div class="students-row-actions">
                                        <form method="POST" action="{{ route('admin.students.verify', $student) }}" data-confirm-title="Approve student account?" data-confirm-message="{{ 'Approve '.$student->name.' for student account access?' }}" data-confirm-accept="Approve student">
                                            @csrf
                                            <button type="submit" class="students-action-button is-approve" title="Approve registration"><i class="bi bi-check-lg" aria-hidden="true"></i><span>Approve</span></button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.students.reject', $student) }}" data-confirm-title="Reject registration?" data-confirm-message="Reject and remove this registration?" data-confirm-accept="Reject registration" data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="students-action-button is-reject" title="Reject registration"><i class="bi bi-x-lg" aria-hidden="true"></i><span>Reject</span></button>
                                        </form>
                                    </div></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    @else
    <section class="students-empty-card is-clear" aria-label="No pending registrations">
        <span><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><strong>All registrations are reviewed</strong><small>There are no students waiting for verification right now.</small></div>
    </section>
    @endif

    <section class="students-panel students-verified-panel" aria-labelledby="verifiedStudentsTitle">
        <div class="students-panel-heading">
            <span class="students-panel-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
            <div>
                <span class="students-eyebrow">Student directory</span>
                <h2 id="verifiedStudentsTitle">Verified students</h2>
                <p>Manage access while preserving election history and audit records.</p>
            </div>
            <span class="students-count-badge">{{ number_format($totalVerifiedCount) }} accounts</span>
        </div>
        @if($verified->isEmpty())
            <div class="students-empty-inline"><i class="bi bi-person-lines-fill" aria-hidden="true"></i>{{ $activeBlockId ? 'No verified students in this block.' : 'No verified students yet.' }}</div>
        @else
            <div class="students-groups-list">
                @foreach($verified as $blockId => $students)
                    @php
                        $block = $students->first()?->block;
                    @endphp
                    <article class="students-block-group">
                        <div class="students-block-heading">
                            <span class="students-block-icon"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span>
                            <div><strong>@if($block)BSIT {{ $block->section }}@else Unassigned students @endif</strong><small>@if($block){{ $block->yearLabel() }} · Semester {{ $block->semester }}@if($block->track) · {{ $block->majorName() }}@endif @else Block assignment required @endif</small></div>
                            <span class="students-block-count">{{ $students->count() }} {{ \Illuminate\Support\Str::plural('student', $students->count()) }}</span>
                        </div>
                        <div class="students-table-viewport" tabindex="0" aria-label="Verified students in {{ $block ? 'BSIT '.$block->section : 'unassigned block' }}">
                            <table class="students-table">
                                <thead><tr><th scope="col">Student ID</th><th scope="col">Full name</th><th scope="col">School email</th><th scope="col">Account status</th><th scope="col">Actions</th></tr></thead>
                                <tbody>
                                @foreach($students as $student)
                                    <tr class="student-search-row">
                                        <td><span class="students-id">{{ $student->student_id }}</span></td>
                                        <td><div class="students-person-cell"><span class="students-avatar" aria-hidden="true">@if($student->profile_photo_path)<img src="{{ $student->profilePhotoUrl() }}" alt="" loading="lazy">@else{{ strtoupper(substr($student->name, 0, 1)) }}@endif</span><strong>{{ $student->name }}</strong></div></td>
                                        <td><span class="students-email-text">{{ $student->email }}</span></td>
                                        <td>@if($student->is_active)<span class="students-account-status is-active"><i class="bi bi-check-circle" aria-hidden="true"></i> Active</span>@else<span class="students-account-status is-inactive"><i class="bi bi-pause-circle" aria-hidden="true"></i> Inactive</span>@endif</td>
                                        <td><div class="students-row-actions">
                                            @php
                                                $statusConfirmation = $student->is_active
                                                    ? 'Deactivate '.$student->name.'? They will no longer be able to sign in. Election history will be kept.'
                                                    : 'Reactivate '.$student->name.'? They will be able to sign in again.';
                                            @endphp
                                            <form method="POST" action="{{ route('admin.students.status', $student) }}" data-confirm-title="{{ $student->is_active ? 'Deactivate student account?' : 'Reactivate student account?' }}" data-confirm-message="{{ $statusConfirmation }}" data-confirm-accept="{{ $student->is_active ? 'Deactivate account' : 'Reactivate account' }}" data-confirm-variant="{{ $student->is_active ? 'danger' : 'warning' }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="students-action-button {{ $student->is_active ? 'is-deactivate' : 'is-approve' }}" title="{{ $student->is_active ? 'Deactivate student' : 'Reactivate student' }}"><i class="bi {{ $student->is_active ? 'bi-person-slash' : 'bi-person-check' }}" aria-hidden="true"></i><span>{{ $student->is_active ? 'Deactivate' : 'Reactivate' }}</span></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.students.destroy', $student) }}" data-confirm-title="Remove student?" data-confirm-message="{{ 'Remove '.$student->name.' from the system?' }}" data-confirm-accept="Remove student" data-confirm-variant="danger" data-confirm-eyebrow="Permanent action">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="students-delete-button" title="Remove student" aria-label="Remove {{ $student->name }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                            </form>
                                        </div></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

@push('scripts')
<script>
    (() => {
        const search = document.getElementById('studentSearch');
        const rows = [...document.querySelectorAll('.student-search-row')];
        const empty = document.getElementById('studentsNoSearchResults');
        const panels = [...document.querySelectorAll('.students-panel')];
        const groups = [...document.querySelectorAll('.students-block-group')];
        const defaultEmptyStates = [...document.querySelectorAll('.students-empty-card, .students-empty-inline')];

        function filterStudents() {
            const query = (search?.value || '').trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const match = row.innerText.toLocaleLowerCase().includes(query);
                row.hidden = !match;
                if (match) visible++;
            });
            groups.forEach((group) => {
                const hasVisibleRows = group.querySelector('.student-search-row:not([hidden])') !== null;
                group.hidden = !hasVisibleRows;
            });
            panels.forEach((panel) => {
                const panelRows = panel.querySelectorAll('.student-search-row');
                if (panelRows.length) panel.hidden = panel.querySelector('.student-search-row:not([hidden])') === null;
            });
            defaultEmptyStates.forEach((state) => { state.hidden = query.length > 0; });
            if (empty) empty.hidden = query.length === 0 || visible > 0;
        }

        search?.addEventListener('input', filterStudents);
        filterStudents();
    })();
</script>
@endpush
</x-layouts.app>
