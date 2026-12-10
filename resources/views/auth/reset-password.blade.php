@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="reset-password-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></div>
            <span class="portal-card-kicker">SECURE ACCOUNT ACCESS</span>
            <h2 id="reset-password-heading">Set a new password</h2>
            <p>Choose a password you have not used for this account before.</p>
        </div>

        @if ($errors->any())
        <div class="portal-error" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-3">
                <label class="form-label-dark" for="resetEmail">Account email</label>
                <input type="email" name="email" id="resetEmail" class="form-control-dark" autocomplete="username"
                       value="{{ old('email', $email) }}" placeholder="Your account email" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label-dark" for="newPassword">New password</label>
                <input type="password" name="password" id="newPassword" class="form-control-dark" autocomplete="new-password"
                       minlength="8" maxlength="12" placeholder="8 to 12 characters" required>
                <p class="portal-reset-note">Use 8 to 12 characters.</p>
            </div>

            <div class="mb-3">
                <label class="form-label-dark" for="newPasswordConfirmation">Confirm new password</label>
                <input type="password" name="password_confirmation" id="newPasswordConfirmation" class="form-control-dark" autocomplete="new-password"
                       minlength="8" maxlength="12" placeholder="Enter the new password again" required>
            </div>

            <button type="submit" class="portal-submit">Save new password <i class="bi bi-check2" aria-hidden="true"></i></button>
        </form>

        <div class="portal-reset-actions">
            <a href="{{ route('password.request') }}" class="portal-link"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Request a new code</a>
            <a href="{{ route('login') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
