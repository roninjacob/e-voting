<x-layouts.app title="My Ballot">
<section class="voter-ballot-page">
    <div class="ballot-page-heading">
        <div>
            <a class="ballot-back-link" href="{{ route('voter.elections') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to elections</a>
            <span class="dashboard-eyebrow">CICS STUDENT ELECTION</span>
            <h1>{{ $election->title }}</h1>
            @if($election->description)
                <p class="ballot-page-description">{{ $election->description }}</p>
            @endif
        </div>
        <div class="ballot-election-badge"><i class="bi bi-unlock" aria-hidden="true"></i> Voting is open</div>
    </div>

    <div class="ballot-guidance" role="note">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <div><strong>Review each position before you submit.</strong><span>Choose up to the allowed number of candidates. Your selections are final after submission.</span></div>
    </div>

    <div class="ballot-validation-message" id="ballotValidationMessage" role="alert" tabindex="-1" hidden></div>

    <form id="ballotForm" method="POST" action="{{ route('voter.ballot.store', $election) }}">
        @csrf

        @forelse($election->positions as $position)
            <section class="ballot-position-card mb-4" aria-labelledby="position-title-{{ $position->id }}">
                <header class="ballot-position-header">
                    <div>
                        <span class="ballot-position-kicker">POSITION</span>
                        <h2 id="position-title-{{ $position->id }}">{{ $position->name }}</h2>
                    </div>
                    <div class="ballot-position-rule">
                        <strong>Select up to {{ $position->max_votes }}</strong>
                        <span>{{ $position->is_required ? 'A selection is required' : 'You may abstain' }}</span>
                    </div>
                </header>

                <div class="ballot-position-content">
                    @if($position->candidates->isEmpty())
                        <p class="ballot-empty-position">No active candidates are listed for this position.</p>
                    @else
                        @php
                            $oldSelections = old('selections.'.$position->id, []);
                            $oldSelections = is_array($oldSelections) ? array_map('strval', array_filter($oldSelections, 'is_scalar')) : [];
                        @endphp
                        <div class="row g-3 candidate-group"
                             role="group"
                             aria-labelledby="position-title-{{ $position->id }}"
                             data-max="{{ $position->max_votes }}"
                             data-required="{{ $position->is_required ? '1' : '0' }}"
                             data-position="{{ $position->name }}">
                            @foreach($position->candidates as $candidate)
                                @php($isChecked = in_array((string) $candidate->id, $oldSelections, true))
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label class="ballot-candidate{{ $isChecked ? ' is-selected' : '' }}" data-id="{{ $candidate->id }}">
                                        <input type="checkbox"
                                               name="selections[{{ $position->id }}][]"
                                               value="{{ $candidate->id }}"
                                               class="candidate-checkbox"
                                               @checked($isChecked)>
                                        <span class="ballot-choice-indicator" aria-hidden="true"><i class="bi bi-check2"></i></span>

                                        <span class="ballot-candidate-top">
                                            @if($candidate->photo_path)
                                                <img src="{{ asset('storage/'.$candidate->photo_path) }}" class="ballot-candidate-photo" alt="Portrait of {{ $candidate->full_name }}">
                                            @else
                                                <span class="ballot-candidate-photo ballot-candidate-placeholder" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                                            @endif
                                            <span class="ballot-candidate-identity">
                                                <strong class="ballot-candidate-name">{{ $candidate->full_name }}</strong>
                                                <span class="ballot-candidate-party">{{ $candidate->party ?: 'Independent candidate' }}</span>
                                            </span>
                                        </span>

                                        <span class="ballot-candidate-platform-label">Platform</span>
                                        <span class="ballot-candidate-platform">{{ $candidate->platform ?: 'Platform not provided yet.' }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="ballot-position-feedback" aria-live="polite">
                            <span class="ballot-limit-note"></span>
                            <span class="ballot-selected-count">0 selected</span>
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <div class="ballot-empty-position">This election has no positions yet. Contact the election administrator.</div>
        @endforelse

        @if($election->positions->isNotEmpty())
            <div class="ballot-submit-row">
                <span><i class="bi bi-shield-check" aria-hidden="true"></i> Your voting receipt will not include your candidate selections.</span>
                <button type="button" class="dashboard-button" data-bs-toggle="modal" data-bs-target="#confirmModal">
                    Review and submit <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </form>
</section>

<div class="modal fade ballot-confirm-modal" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div class="ballot-modal-heading">
                    <span class="ballot-modal-heading-icon"><i class="bi bi-ui-checks" aria-hidden="true"></i></span>
                    <div><span class="ballot-modal-kicker">FINAL REVIEW</span><h2 class="modal-title" id="confirmModalTitle">Review your ballot</h2><p id="confirmModalDescription">Check each position and confirm the candidates you selected.</p></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="ballot-finality-note"><i class="bi bi-shield-lock" aria-hidden="true"></i><span><strong>Your ballot is private and final.</strong><small>You cannot change your selections after submission. Your receipt will not show your candidate choices.</small></span></div>
                <div class="ballot-summary-overview" aria-live="polite">
                    <span class="ballot-summary-overview-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                    <span><strong id="confirmSummaryCount">Review your candidate selections</strong><small id="confirmSummaryNote">Your choices are grouped by position below.</small></span>
                </div>
                <div class="ballot-confirm-summary" id="confirmSummary"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to ballot</button>
                <button type="button" id="btnSubmitVotes" class="dashboard-button"><i class="bi bi-check2-circle" aria-hidden="true"></i> Submit final ballot</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('ballotForm');
    const confirmModal = document.getElementById('confirmModal');
    const validationMessage = document.getElementById('ballotValidationMessage');
    const submitButton = document.getElementById('btnSubmitVotes');
    const summaryCount = document.getElementById('confirmSummaryCount');
    const summaryNote = document.getElementById('confirmSummaryNote');

    if (confirmModal) document.body.appendChild(confirmModal);

    const updateGroup = (group) => {
        const max = Number.parseInt(group.dataset.max, 10) || 1;
        const inputs = [...group.querySelectorAll('.candidate-checkbox')];
        const selected = inputs.filter((input) => input.checked);
        const limitReached = selected.length >= max;

        inputs.forEach((input) => {
            const card = input.closest('.ballot-candidate');
            card.classList.toggle('is-selected', input.checked);
            input.disabled = limitReached && !input.checked;
            card.classList.toggle('is-disabled', input.disabled);
        });

        const note = group.parentElement.querySelector('.ballot-limit-note');
        const count = group.parentElement.querySelector('.ballot-selected-count');
        count.textContent = `${selected.length} of ${max} selected`;
        note.textContent = limitReached ? `You have reached the limit of ${max}. Unselect a candidate to choose another.` : '';
    };

    document.querySelectorAll('.candidate-group').forEach((group) => {
        updateGroup(group);
        group.addEventListener('change', (event) => {
            if (!event.target.matches('.candidate-checkbox')) return;
            updateGroup(group);
            validationMessage.hidden = true;
            validationMessage.textContent = '';
        });
    });

    confirmModal?.addEventListener('show.bs.modal', (event) => {
        const summary = document.getElementById('confirmSummary');
        summary.replaceChildren();

        let missingRequiredSelection = null;
        const groups = [...document.querySelectorAll('.candidate-group')];
        let totalSelected = 0;

        groups.forEach((group, index) => {
            const selected = [...group.querySelectorAll('.candidate-checkbox:checked')];
            totalSelected += selected.length;
            if (group.dataset.required === '1' && selected.length === 0 && !missingRequiredSelection) {
                missingRequiredSelection = group;
            }

            const row = document.createElement('article');
            row.className = 'ballot-summary-row';

            const heading = document.createElement('div');
            heading.className = 'ballot-summary-position-heading';
            const number = document.createElement('span');
            number.className = 'ballot-summary-position-number';
            number.textContent = String(index + 1).padStart(2, '0');
            const positionDetails = document.createElement('span');
            positionDetails.className = 'ballot-summary-position-details';
            const position = document.createElement('strong');
            position.textContent = group.dataset.position;
            const selectionLabel = document.createElement('small');
            selectionLabel.textContent = selected.length === 0
                ? 'No candidate selected'
                : `${selected.length} candidate${selected.length === 1 ? '' : 's'} selected`;
            positionDetails.append(position, selectionLabel);
            const positionState = document.createElement('span');
            positionState.className = `ballot-summary-state${selected.length === 0 ? ' is-abstain' : ''}`;
            positionState.innerHTML = selected.length === 0
                ? '<i class="bi bi-dash-circle" aria-hidden="true"></i> Abstain'
                : '<i class="bi bi-check-circle-fill" aria-hidden="true"></i> Selected';
            heading.append(number, positionDetails, positionState);
            row.append(heading);

            if (selected.length > 0) {
                const choices = document.createElement('div');
                choices.className = 'ballot-summary-choices';

                selected.forEach((input) => {
                    const candidateCard = input.closest('.ballot-candidate');
                    const candidate = document.createElement('div');
                    candidate.className = 'ballot-summary-candidate';
                    const sourcePhoto = candidateCard.querySelector('.ballot-candidate-photo');
                    if (sourcePhoto) {
                        const photo = sourcePhoto.cloneNode(true);
                        photo.classList.add('ballot-summary-photo');
                        if (photo instanceof HTMLImageElement) {
                            photo.alt = '';
                            photo.loading = 'lazy';
                        }
                        candidate.append(photo);
                    }

                    const identity = document.createElement('span');
                    identity.className = 'ballot-summary-candidate-identity';
                    const candidateName = document.createElement('strong');
                    candidateName.textContent = candidateCard.querySelector('.ballot-candidate-name')?.textContent.trim() ?? 'Candidate';
                    const candidateParty = document.createElement('small');
                    candidateParty.textContent = candidateCard.querySelector('.ballot-candidate-party')?.textContent.trim() ?? 'Independent candidate';
                    identity.append(candidateName, candidateParty);
                    candidate.append(identity);
                    choices.append(candidate);
                });

                row.append(choices);
            } else {
                const abstain = document.createElement('div');
                abstain.className = 'ballot-summary-abstain';
                abstain.innerHTML = '<i class="bi bi-dash-circle" aria-hidden="true"></i><span>No selection for this position</span>';
                row.append(abstain);
            }

            summary.appendChild(row);
        });

        if (summaryCount) summaryCount.textContent = `${totalSelected} candidate${totalSelected === 1 ? '' : 's'} selected`;
        if (summaryNote) summaryNote.textContent = `Across ${groups.length} position${groups.length === 1 ? '' : 's'} · Review the names and photos before submitting.`;

        if (missingRequiredSelection) {
            event.preventDefault();
            const positionTitle = document.getElementById(missingRequiredSelection.getAttribute('aria-labelledby'));
            validationMessage.textContent = `Choose at least one candidate for ${positionTitle.textContent}.`;
            validationMessage.hidden = false;
            validationMessage.focus?.();
            missingRequiredSelection.querySelector('.candidate-checkbox')?.focus();
            missingRequiredSelection.closest('.ballot-position-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    submitButton?.addEventListener('click', () => {
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Submitting...';
        form.requestSubmit();
    });
});
</script>
@endpush
</x-layouts.app>
