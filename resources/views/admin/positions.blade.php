<x-layouts.app title="Manage Positions">
<div class="page-header d-flex align-items-center gap-3">
    <a href="{{ route('admin.elections.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Back to elections">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
    </a>
    <div>
        <h2 style="margin-bottom:4px;">{{ $election->title }}</h2>
        <div class="election-status-bar">
            <span class="badge-status badge-{{ $election->status }}">{{ ucfirst($election->status) }}</span>
            <span>{{ $election->scopeLabel() }}</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        @if($election->status === 'draft')
        <div class="dark-card mb-4">
            <div class="card-head"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add Position</div>
            <div class="card-body-inner">
                <form method="POST" action="{{ route('admin.positions.store', $election) }}" class="row g-3">
                    @csrf
                    <div class="col-12 col-md-5">
                        <label class="form-label text-muted small text-uppercase fw-bold" for="newPositionName">Position Name</label>
                        <input id="newPositionName" class="form-control bg-dark text-light border-secondary" name="name" placeholder="e.g. President" maxlength="100" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-muted small text-uppercase fw-bold" for="newPositionMax">Max Votes</label>
                        <input id="newPositionMax" class="form-control bg-dark text-light border-secondary" name="max_votes" type="number" min="1" max="10" value="1" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label text-muted small text-uppercase fw-bold" for="newPositionOrder">Display Order</label>
                        <input id="newPositionOrder" class="form-control bg-dark text-light border-secondary" name="sort_order" type="number" min="0" value="{{ $election->positions->count() + 1 }}" required>
                    </div>
                    <div class="col-12 col-md-3 d-flex align-items-end">
                        <button type="submit" class="dashboard-button"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Position</button>
                    </div>
                    <div class="col-12">
                        <label class="position-required-toggle"><input type="checkbox" name="is_required" value="1" checked> <span>Require students to choose a candidate for this position</span></label>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <div class="dark-card">
            <div class="card-head">Positions and Candidates</div>
            <div class="position-editor-note">@if($election->status === 'draft')Edit each position below, then press its save button. These settings lock when voting setup is finished.@else Position details are locked after draft setup is finished.@endif</div>
            <div class="position-editor-table-wrap">
                <table class="dark-table position-editor-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Position</th>
                            <th>Max Votes</th>
                            <th>Required</th>
                            <th>Candidates</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($election->positions as $position)
                        <tr>
                            @if($election->status === 'draft')
                                <td>
                                    <form id="position-update-{{ $position->id }}" method="POST" action="{{ route('admin.positions.update', [$election, $position]) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <input form="position-update-{{ $position->id }}" class="form-control form-control-sm position-editor-input position-editor-order" aria-label="Display order for {{ $position->name }}" name="sort_order" type="number" min="0" value="{{ $position->sort_order }}" required>
                                </td>
                                <td><input form="position-update-{{ $position->id }}" class="form-control form-control-sm position-editor-input" aria-label="Position name" name="name" value="{{ $position->name }}" maxlength="100" required></td>
                                <td><input form="position-update-{{ $position->id }}" class="form-control form-control-sm position-editor-input position-editor-votes" aria-label="Maximum votes for {{ $position->name }}" name="max_votes" type="number" min="1" max="10" value="{{ $position->max_votes }}" required></td>
                                <td><label class="position-required-toggle position-required-toggle--compact"><input form="position-update-{{ $position->id }}" type="checkbox" name="is_required" value="1" @checked($position->is_required)> <span>Required</span></label></td>
                            @else
                                <td>{{ $position->sort_order }}</td>
                                <td class="position-editor-name">{{ $position->name }}</td>
                                <td>{{ $position->max_votes }}</td>
                                <td>{{ $position->is_required ? 'Yes' : 'Optional' }}</td>
                            @endif
                            <td>
                                <a href="{{ route('admin.candidates.index', $election) }}#position-{{ $position->id }}" class="position-candidate-link">
                                    {{ $position->candidates->count() }} candidate(s)
                                </a>
                            </td>
                            <td class="position-editor-actions">
                                @if($election->status === 'draft')
                                    <button form="position-update-{{ $position->id }}" type="submit" class="btn-sm-icon" title="Save position changes" aria-label="Save changes to {{ $position->name }}"><i class="bi bi-check-lg" aria-hidden="true"></i></button>
                                    <form method="POST" action="{{ route('admin.positions.destroy', [$election, $position]) }}" class="d-inline" data-confirm-title="Remove position?" data-confirm-message="Remove this position and any candidates listed under it?" data-confirm-accept="Remove position" data-confirm-variant="danger" data-confirm-eyebrow="Permanent action">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-sm-icon danger" title="Remove {{ $position->name }}" aria-label="Remove {{ $position->name }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.candidates.index', $election) }}#position-{{ $position->id }}" class="position-candidate-link" title="Manage candidates for {{ $position->name }}">Manage candidates</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="position-editor-empty">No positions added yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</x-layouts.app>
