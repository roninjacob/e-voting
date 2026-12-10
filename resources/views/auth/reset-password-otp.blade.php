@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="reset-password-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></div>
            <span class="portal-card-kicker">SECURE ACCOUNT ACCESS</span>
            <h2 id="reset-password-heading">Set a new password</h2>
            <p>Create a new password for <strong>{{ session('password_reset_verified_email') }}</strong>.</p>
        </div>

        @if ($errors->any())
        <div class="portal-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.otp.update') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label-dark" for="newPassword">New password</label>
                <input type="password" name="password" id="newPassword" class="form-control-dark" autocomplete="new-password"
                       minlength="8" maxlength="12" placeholder="8 to 12 characters" required autofocus>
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
            <a href="{{ route('password.request') }}" class="portal-link"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Start over</a>
            <a href="{{ route('login') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
