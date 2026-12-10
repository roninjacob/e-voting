<x-layouts.app title="My Profile">
@php
    $user = auth()->user();
    $accountRoleLabel = $user->isElectionManager() ? ucfirst($user->role) : 'Student voter';
@endphp

<div class="dashboard-topline">
    <span><i class="bi bi-person-circle" aria-hidden="true"></i> Account <span>/</span> My profile</span>
    <span class="dashboard-soft-label">{{ $user->isElectionManager() ? ucfirst($user->role).' account' : 'Student account' }}</span>
</div>

<section class="dashboard-hero profile-hero">
    <div class="dashboard-hero-content">
        <span class="dashboard-eyebrow">YOUR ACCOUNT</span>
        <h1>Your profile, <em>your voice.</em></h1>
        <p>Update your display name and profile photo. Your registered email stays tied to your election account.</p>
    </div>
</section>

<section class="dashboard-panel profile-panel" aria-labelledby="profile-heading">
    <div class="dashboard-panel-head">
        <div><h2 id="profile-heading">Profile details</h2><p>Keep your account information current.</p></div>
    </div>
    <div class="dashboard-panel-body">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="profile-form">
            @csrf
            @method('PUT')

            <div class="profile-photo-row">
                <div class="profile-photo-preview-wrap" aria-live="polite">
                    <img
                        class="profile-photo-preview"
                        id="profilePhotoPreview"
                        src="{{ $user->profilePhotoUrl() ?? '' }}"
                        data-saved-src="{{ $user->profilePhotoUrl() ?? '' }}"
                        alt="Profile photo preview"
                        @if(!$user->profile_photo_path) hidden @endif
                    >
                    <span class="profile-photo-preview profile-photo-initial" id="profilePhotoInitial" @if($user->profile_photo_path) hidden @endif>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                </div>
                <div class="profile-photo-fields">
                    <label class="form-label-dark" for="profilePhoto">Profile photo</label>
                    <input class="form-control-dark profile-file-input" type="file" name="photo" id="profilePhoto" accept="image/jpeg,image/png,image/webp">
                    <p class="portal-field-hint">JPG, PNG, or WebP. Maximum file size: 8 MB. Larger photos are resized automatically.</p>
                    <p class="profile-photo-status" id="profilePhotoStatus" role="status" aria-live="polite"></p>
                    @if($user->profile_photo_path)
                    <label class="profile-remove-photo"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
                    @endif
                    @error('photo')<p class="profile-field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="profile-form-grid">
                <div>
                    <label class="form-label-dark" for="profileName">Full name</label>
                    <input class="form-control-dark" type="text" name="name" id="profileName" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
                    @error('name')<p class="profile-field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label-dark" for="profileEmail">Account email</label>
                    <input class="form-control-dark" type="email" id="profileEmail" value="{{ $user->email }}" readonly aria-describedby="profileEmailHint">
                    <p class="portal-field-hint" id="profileEmailHint">Contact the election administrator if your school email needs correction.</p>
                </div>
            </div>

            <div class="profile-form-actions">
                <button type="submit" class="dashboard-button"><i class="bi bi-check2" aria-hidden="true"></i> Save profile</button>
            </div>
        </form>
    </div>
</section>

<section class="profile-account-overview" aria-label="Account overview">
    <div class="profile-overview-heading">
        <span class="profile-overview-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
        <div><span>Account overview</span><strong>Access and security</strong></div>
    </div>
    <div class="profile-overview-item">
        <small>Account type</small><strong>{{ $accountRoleLabel }}</strong>
    </div>
    <div class="profile-overview-item">
        <small>Account status</small><strong class="{{ $user->is_active ? 'is-account-active' : 'is-account-inactive' }}"><i class="bi {{ $user->is_active ? 'bi-check-circle-fill' : 'bi-pause-circle-fill' }}" aria-hidden="true"></i>{{ $user->is_active ? 'Active' : 'Inactive' }}</strong>
    </div>
    <div class="profile-overview-item">
        <small>Email verification</small><strong class="{{ $user->email_verified_at ? 'is-account-active' : 'is-account-pending' }}"><i class="bi {{ $user->email_verified_at ? 'bi-patch-check-fill' : 'bi-clock-fill' }}" aria-hidden="true"></i>{{ $user->email_verified_at ? 'Verified' : 'Pending' }}</strong>
    </div>
    <div class="profile-overview-item">
        <small>Member since</small><strong>{{ $user->created_at?->format('M Y') ?? '—' }}</strong>
    </div>
</section>

<details class="profile-password-panel">
    <summary>
        <span class="profile-overview-icon is-password"><i class="bi bi-key" aria-hidden="true"></i></span>
        <span class="profile-password-summary"><strong>Change password</strong><small>Update your sign-in password from your account.</small></span>
        <span class="profile-password-toggle"><i class="bi bi-chevron-down" aria-hidden="true"></i></span>
    </summary>
    <form method="POST" action="{{ route('profile.password.update') }}" class="profile-password-form">
        @csrf
        @method('PATCH')
        <div class="profile-password-grid">
            <div>
                <label class="form-label-dark" for="currentPassword">Current password</label>
                <input class="form-control-dark" type="password" name="current_password" id="currentPassword" required autocomplete="current-password">
                @error('current_password')<p class="profile-field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label-dark" for="newPassword">New password</label>
                <input class="form-control-dark" type="password" name="password" id="newPassword" required minlength="8" maxlength="12" autocomplete="new-password" aria-describedby="passwordRules">
                <p class="portal-field-hint" id="passwordRules">Use 8–12 characters.</p>
                @error('password')<p class="profile-field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label-dark" for="confirmNewPassword">Confirm new password</label>
                <input class="form-control-dark" type="password" name="password_confirmation" id="confirmNewPassword" required minlength="8" maxlength="12" autocomplete="new-password">
            </div>
        </div>
        <div class="profile-password-actions"><button type="submit" class="dashboard-button"><i class="bi bi-lock" aria-hidden="true"></i> Update password</button></div>
    </form>
</details>

@push('scripts')
<script>
(() => {
    const input = document.getElementById('profilePhoto');
    const form = input?.form;
    const status = document.getElementById('profilePhotoStatus');
    const preview = document.getElementById('profilePhotoPreview');
    const initial = document.getElementById('profilePhotoInitial');
    // Stay below PHP's previous 2 MB limit too, so a running server can save immediately.
    const maxBytes = 1_700_000;
    let isOptimizing = false;
    let optimizationFailed = false;
    let previewUrl = null;

    if (!input || !form || !status || !preview || !initial) return;

    const showStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const resetPreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        const savedSrc = preview.dataset.savedSrc;
        if (savedSrc) {
            preview.src = savedSrc;
            preview.hidden = false;
            initial.hidden = true;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
            initial.hidden = false;
        }
    };

    const showPreview = file => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        initial.hidden = true;
    };

    input.addEventListener('change', async () => {
        optimizationFailed = false;
        const photo = input.files?.[0];
        if (!photo) {
            showStatus('');
            resetPreview();
            return;
        }

        showPreview(photo);

        if (photo.size <= maxBytes) {
            showStatus('');
            return;
        }

        isOptimizing = true;
        showStatus('Resizing the photo to fit the upload limit…');

        try {
            if (typeof createImageBitmap !== 'function') throw new Error('Image resizing is unavailable.');

            const bitmap = await createImageBitmap(photo);
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Canvas is unavailable.');

            let scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
            let optimizedBlob = null;

            for (let attempt = 0; attempt < 9; attempt++) {
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                context.clearRect(0, 0, canvas.width, canvas.height);
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

                const quality = Math.max(.55, .84 - (attempt % 3) * .1);
                optimizedBlob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', quality));
                if (optimizedBlob && optimizedBlob.size <= maxBytes) break;
                if (attempt % 3 === 2) scale *= .78;
            }

            bitmap.close?.();

            if (!optimizedBlob || optimizedBlob.size > maxBytes) throw new Error('The resized photo is still too large.');

            const optimizedFile = new File(
                [optimizedBlob],
                `${photo.name.replace(/\.[^.]+$/, '') || 'profile-photo'}.webp`,
                { type: 'image/webp', lastModified: Date.now() }
            );
            const transfer = new DataTransfer();
            transfer.items.add(optimizedFile);
            input.files = transfer.files;
            showPreview(optimizedFile);

            showStatus(`Photo optimized to ${(optimizedFile.size / 1024 / 1024).toFixed(2)} MB.`);
        } catch (error) {
            input.value = '';
            optimizationFailed = true;
            resetPreview();
            showStatus('Could not resize this photo. Choose another JPG, PNG, or WebP image.', true);
        } finally {
            isOptimizing = false;
        }
    });

    form.addEventListener('submit', event => {
        if (isOptimizing) {
            event.preventDefault();
            showStatus('Wait for the photo to finish resizing before saving.');
        } else if (optimizationFailed || (input.files?.[0]?.size ?? 0) > maxBytes) {
            event.preventDefault();
            showStatus('Choose a smaller image before saving your profile.', true);
        }
    });
})();
</script>
@endpush
</x-layouts.app>
