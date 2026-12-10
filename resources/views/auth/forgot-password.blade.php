@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="forgot-password-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-key"></i></div>
            <span class="portal-card-kicker">ACCOUNT RECOVERY</span>
            <h2 id="forgot-password-heading">Forgot your password?</h2>
            <p>Enter the email address registered to your account. We will send a one-time code so you can securely set a new password.</p>
        </div>

        @if (session('status'))
        <div class="portal-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ session('status') }}
        </div>
        @endif

        @if ($errors->any())
        <div class="portal-error" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label-dark" for="resetEmail">Account email</label>
                <div style="position:relative;">
                    <i class="bi bi-envelope" aria-hidden="true" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                    <input type="email" name="email" id="resetEmail" class="form-control-dark" autocomplete="email"
                           style="padding-left:36px;" value="{{ old('email') }}" placeholder="Your student or admin email" required autofocus>
                </div>
            </div>
            <button type="submit" class="portal-submit">Send verification code <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i></button>
        </form>

        <div class="portal-card-note">
            <p style="margin:0 0 9px;">Can’t access this email?</p>
            <a href="{{ route('password.email-change.request') }}" class="portal-link"><i class="bi bi-envelope-arrow-up" aria-hidden="true"></i> Request an email change</a>
            <div style="margin-top:9px;"><a href="{{ route('login') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a></div>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
