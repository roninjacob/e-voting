<x-layouts.app title="Manage Candidates">
<div class="page-header d-flex align-items-center gap-3">
    <a href="{{ route('admin.positions.index', $election) }}" class="btn btn-outline-secondary btn-sm" aria-label="Back to positions">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
    </a>
    <div>
        <h2 style="margin-bottom:4px;">Candidates for {{ $election->title }}</h2>
        <div class="election-status-bar">
            <span class="badge-status badge-{{ $election->status }}">{{ ucfirst($election->status) }}</span>
            <span>{{ $election->scopeLabel() }}</span>
        </div>
    </div>
</div>

<div class="candidate-admin-notice" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>Candidate details contain only the name, partylist, platform, and optional photo. The selected image is converted and compressed automatically before it is uploaded.</span>
</div>

@forelse($election->positions as $position)
<section class="dark-card admin-candidate-position mb-4" id="position-{{ $position->id }}" aria-labelledby="candidate-position-{{ $position->id }}">
    <header class="admin-candidate-position-head">
        <div>
            <span class="dashboard-eyebrow">POSITION</span>
            <h3 id="candidate-position-{{ $position->id }}">{{ $position->name }}</h3>
        </div>
        <span class="admin-candidate-rule">Each voter may select up to {{ $position->max_votes }}</span>
    </header>

    <div class="card-body-inner admin-candidate-position-body">
        @if($canManageCandidates)
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.candidates.store', [$election, $position]) }}" class="admin-candidate-form">
            @csrf
            <div class="admin-candidate-form-heading"><i class="bi bi-person-plus" aria-hidden="true"></i> Add candidate for {{ $position->name }}</div>
            <div class="admin-candidate-fields">
                <div>
                    <label class="form-label" for="candidate-name-{{ $position->id }}">Candidate name <span class="required-mark">*</span></label>
                    <input id="candidate-name-{{ $position->id }}" class="form-control" name="full_name" maxlength="150" placeholder="Official full name" required>
                </div>
                <div>
                    <label class="form-label" for="candidate-party-{{ $position->id }}">Partylist <span class="optional-mark">Optional</span></label>
                    <input id="candidate-party-{{ $position->id }}" class="form-control" name="party" maxlength="100" placeholder="Partylist or Independent">
                </div>
                <div class="admin-candidate-field-full">
                    <label class="form-label" for="candidate-platform-{{ $position->id }}">Platform <span class="optional-mark">Optional</span></label>
                    <textarea id="candidate-platform-{{ $position->id }}" class="form-control" name="platform" rows="3" placeholder="Candidate's platform"></textarea>
                </div>
                <div class="admin-candidate-field-full">
                    <label class="form-label" for="candidate-photo-{{ $position->id }}">Photo <span class="optional-mark">Optional</span></label>
                    <input id="candidate-photo-{{ $position->id }}" class="form-control candidate-photo-input" type="file" name="photo" accept="image/*" aria-describedby="candidate-photo-help-{{ $position->id }}">
                    <small class="admin-candidate-help" id="candidate-photo-help-{{ $position->id }}">The image is compressed below 1 MB before upload.</small>
                </div>
                <div class="admin-candidate-field-full candidate-photo-preview-row" hidden>
                    <img class="candidate-photo-preview" alt="Candidate photo preview">
                    <span class="candidate-photo-status" role="status" aria-live="polite"></span>
                </div>
                <div class="admin-candidate-field-full admin-candidate-form-actions">
                    <button type="submit" class="dashboard-button"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add to {{ $position->name }}</button>
                </div>
            </div>
        </form>
        @else
            <div class="candidate-admin-locked"><i class="bi bi-lock" aria-hidden="true"></i> Candidate details are locked after voting opens or a ballot is recorded.</div>
        @endif

        <div class="admin-candidate-list">
            @forelse($position->candidates as $candidate)
                <article class="admin-candidate-card">
                    <div class="admin-candidate-card-main">
                        @if($candidate->photo_path)
                            <img src="{{ asset('storage/'.$candidate->photo_path) }}" class="admin-candidate-photo" alt="Portrait of {{ $candidate->full_name }}">
                        @else
                            <span class="admin-candidate-photo admin-candidate-photo--placeholder" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                        @endif
                        <div class="admin-candidate-info">
                            <h4>{{ $candidate->full_name }}</h4>
                            <p class="admin-candidate-party">{{ $candidate->party ?: 'No partylist listed' }}</p>
                            <p><strong>Platform:</strong> {{ $candidate->platform ?: 'Not provided yet' }}</p>
                        </div>
                        <div class="admin-candidate-controls">
                            <span class="badge-status {{ $candidate->is_active ? 'badge-open' : 'badge-closed' }}">{{ $candidate->is_active ? 'Active' : 'Inactive' }}</span>
                            @if($canManageCandidates)
                                <div class="admin-candidate-actions">
                                    <button type="button" class="btn-sm-icon" data-edit-form="edit-candidate-{{ $candidate->id }}" aria-expanded="false" title="Edit candidate {{ $candidate->full_name }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit candidate</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.candidates.destroy', [$election, $candidate]) }}" data-confirm-title="Remove candidate?" data-confirm-message="{{ 'Remove '.$candidate->full_name.' from '.$position->name.'?' }}" data-confirm-accept="Remove candidate" data-confirm-variant="danger" data-confirm-eyebrow="Permanent action">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-sm-icon danger" title="Remove candidate {{ $candidate->full_name }}" aria-label="Remove candidate {{ $candidate->full_name }}">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($canManageCandidates)
                        <form id="edit-candidate-{{ $candidate->id }}" method="POST" enctype="multipart/form-data" action="{{ route('admin.candidates.update', [$election, $candidate]) }}" class="admin-candidate-form admin-candidate-edit-form" hidden>
                            @csrf
                            @method('PUT')
                            <div class="admin-candidate-form-heading"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit {{ $position->name }} candidate</div>
                            <div class="admin-candidate-fields">
                                <div>
                                    <label class="form-label" for="edit-candidate-name-{{ $candidate->id }}">Candidate name <span class="required-mark">*</span></label>
                                    <input id="edit-candidate-name-{{ $candidate->id }}" class="form-control" name="full_name" maxlength="150" value="{{ $candidate->full_name }}" required>
                                </div>
                                <div>
                                    <label class="form-label" for="edit-candidate-party-{{ $candidate->id }}">Partylist <span class="optional-mark">Optional</span></label>
                                    <input id="edit-candidate-party-{{ $candidate->id }}" class="form-control" name="party" maxlength="100" value="{{ $candidate->party }}">
                                </div>
                                <div class="admin-candidate-field-full">
                                    <label class="form-label" for="edit-candidate-platform-{{ $candidate->id }}">Platform <span class="optional-mark">Optional</span></label>
                                    <textarea id="edit-candidate-platform-{{ $candidate->id }}" class="form-control" name="platform" rows="3">{{ $candidate->platform }}</textarea>
                                </div>
                                <div class="admin-candidate-field-full">
                                    <label class="form-label" for="edit-candidate-photo-{{ $candidate->id }}">New photo <span class="optional-mark">Optional</span></label>
                                    <input id="edit-candidate-photo-{{ $candidate->id }}" class="form-control candidate-photo-input" type="file" name="photo" accept="image/*" aria-describedby="edit-candidate-photo-help-{{ $candidate->id }}">
                                    <small class="admin-candidate-help" id="edit-candidate-photo-help-{{ $candidate->id }}">The image is compressed below 1 MB before upload.</small>
                                </div>
                                @if($candidate->photo_path)
                                    <div class="admin-candidate-field-full d-flex align-items-center gap-2">
                                        <img src="{{ asset('storage/'.$candidate->photo_path) }}" class="candidate-photo-preview" alt="Current photo for {{ $candidate->full_name }}">
                                        <label class="form-check-label small"><input class="form-check-input me-1" type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
                                    </div>
                                @endif
                                <div class="admin-candidate-field-full candidate-photo-preview-row" hidden>
                                    <img class="candidate-photo-preview" alt="New candidate photo preview">
                                    <span class="candidate-photo-status" role="status" aria-live="polite"></span>
                                </div>
                                <div class="admin-candidate-field-full admin-candidate-form-actions">
                                    <button type="button" class="btn btn-outline-secondary" data-cancel-edit="edit-candidate-{{ $candidate->id }}">Cancel</button>
                                    <button type="submit" class="dashboard-button"><i class="bi bi-check-lg" aria-hidden="true"></i> Save candidate</button>
                                </div>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <p class="admin-candidate-empty">No candidates have been added for {{ $position->name }} yet.</p>
            @endforelse
        </div>
    </div>
</section>
@empty
<div class="dark-card admin-candidate-empty">Add positions to this election before adding candidates.</div>
@endforelse

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const maxBytes = 900_000;

    document.querySelectorAll('[data-edit-form]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = document.getElementById(button.dataset.editForm);
            if (!form) return;
            form.hidden = !form.hidden;
            button.setAttribute('aria-expanded', String(!form.hidden));
            if (!form.hidden) form.querySelector('input[name="full_name"]')?.focus();
        });
    });

    document.querySelectorAll('[data-cancel-edit]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = document.getElementById(button.dataset.cancelEdit);
            if (form) form.hidden = true;
            document.querySelector(`[data-edit-form="${button.dataset.cancelEdit}"]`)?.setAttribute('aria-expanded', 'false');
        });
    });

    document.querySelectorAll('.admin-candidate-form').forEach((form) => {
        const input = form.querySelector('.candidate-photo-input');
        const previewRow = form.querySelector('.candidate-photo-preview-row');
        const preview = form.querySelector('.candidate-photo-preview');
        const status = form.querySelector('.candidate-photo-status');
        let previewUrl = null;
        let isOptimizing = false;
        let optimizationFailed = false;
        let resizeToken = 0;

        const clearPreview = () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            preview.removeAttribute('src');
            previewRow.hidden = true;
            status.textContent = '';
            status.classList.remove('is-error');
        };

        const showPreview = (file) => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            previewRow.hidden = false;
        };

        const showStatus = (message, isError = false) => {
            status.textContent = message;
            status.classList.toggle('is-error', isError);
        };

        const loadDrawable = async (file) => {
            if (typeof createImageBitmap === 'function') {
                try {
                    const bitmap = await createImageBitmap(file);
                    return {
                        source: bitmap,
                        width: bitmap.width,
                        height: bitmap.height,
                        release: () => bitmap.close?.(),
                    };
                } catch (error) {
                    // Fall back to the browser's standard image decoder for other supported formats.
                }
            }

            const sourceUrl = URL.createObjectURL(file);
            try {
                const image = await new Promise((resolve, reject) => {
                    const element = new Image();
                    element.onload = () => resolve(element);
                    element.onerror = () => reject(new Error('The browser could not decode the image.'));
                    element.src = sourceUrl;
                });

                return {
                    source: image,
                    width: image.naturalWidth,
                    height: image.naturalHeight,
                    release: () => URL.revokeObjectURL(sourceUrl),
                };
            } catch (error) {
                URL.revokeObjectURL(sourceUrl);
                throw error;
            }
        };

        input.addEventListener('change', async () => {
            const token = ++resizeToken;
            isOptimizing = false;
            optimizationFailed = false;
            const photo = input.files?.[0];

            if (!photo) {
                clearPreview();
                return;
            }

            showPreview(photo);
            isOptimizing = true;
            showStatus('Converting and compressing the image before upload...');

            try {
                const drawable = await loadDrawable(photo);
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                if (!context) throw new Error('Image canvas is unavailable.');

                let scale = Math.min(1, 1600 / Math.max(drawable.width, drawable.height));
                let optimizedBlob = null;

                try {
                    for (let attempt = 0; attempt < 20; attempt++) {
                        canvas.width = Math.max(1, Math.round(drawable.width * scale));
                        canvas.height = Math.max(1, Math.round(drawable.height * scale));
                        context.clearRect(0, 0, canvas.width, canvas.height);
                        context.drawImage(drawable.source, 0, 0, canvas.width, canvas.height);

                        const quality = Math.max(.4, .86 - (attempt % 5) * .11);
                        optimizedBlob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
                        if (optimizedBlob && optimizedBlob.size <= maxBytes) break;
                        if (attempt % 5 === 4) scale *= .78;
                    }
                } finally {
                    drawable.release();
                }

                if (token !== resizeToken) return;
                if (!optimizedBlob || optimizedBlob.size > maxBytes) throw new Error('The resized image is still too large.');

                const optimizedFile = new File(
                    [optimizedBlob],
                    `${photo.name.replace(/\.[^.]+$/, '') || 'candidate-photo'}.webp`,
                    { type: 'image/webp', lastModified: Date.now() }
                );
                const transfer = new DataTransfer();
                transfer.items.add(optimizedFile);
                input.files = transfer.files;
                showPreview(optimizedFile);
                showStatus(`Image optimized and ready (${(optimizedFile.size / 1024).toFixed(0)} KB).`);
            } catch (error) {
                if (token !== resizeToken) return;
                input.value = '';
                optimizationFailed = true;
                clearPreview();
                previewRow.hidden = false;
                showStatus('The browser could not read this image. Try another image format such as JPG, PNG, or WebP.', true);
            } finally {
                if (token === resizeToken) isOptimizing = false;
            }
        });

        form.addEventListener('submit', (event) => {
            if (isOptimizing) {
                event.preventDefault();
                previewRow.hidden = false;
                showStatus('Wait for the photo to finish resizing before adding the candidate.', true);
            } else if (optimizationFailed || (input.files?.[0]?.size ?? 0) > maxBytes) {
                event.preventDefault();
                previewRow.hidden = false;
                showStatus('Wait for the image to finish optimizing, then try again.', true);
            }
        });
    });
});
</script>
@endpush
</x-layouts.app>
