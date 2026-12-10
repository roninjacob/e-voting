@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="verify-reset-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></div>
            <span class="portal-card-kicker">ACCOUNT RECOVERY</span>
            <h2 id="verify-reset-heading">Verify your email</h2>
            <p>Enter the 6-digit code sent to <strong>{{ $email }}</strong>. The code expires in 10 minutes.</p>
        </div>

        @if (session('status'))
        <div class="portal-success" role="status"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ session('status') }}</div>
        @endif

        @if ($errors->any())
        <div class="portal-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.otp.verify') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label-dark" for="resetCode">Verification code</label>
                <div style="position:relative;">
                    <i class="bi bi-shield-check" aria-hidden="true" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                    <input type="text" name="code" id="resetCode" class="form-control-dark" inputmode="numeric" autocomplete="one-time-code"
                           pattern="[0-9]{6}" maxlength="6" style="padding-left:36px;letter-spacing:.2em;" value="{{ old('code') }}" placeholder="6-digit code" required autofocus>
                </div>
            </div>
            <button type="submit" class="portal-submit">Verify code <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></button>
        </form>

        <form method="POST" action="{{ route('password.otp.resend') }}" class="mt-3">
            @csrf
            <button type="submit" class="portal-link portal-link-button"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Send a new code</button>
        </form>

        <div class="portal-card-note">
            <a href="{{ route('password.request') }}" class="portal-link"><i class="bi bi-envelope" aria-hidden="true"></i> Use a different email</a>
            <div style="margin-top:9px;"><a href="{{ route('login') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a></div>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
