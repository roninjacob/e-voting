@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="verify-email-change-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></div>
            <span class="portal-card-kicker">VERIFY NEW EMAIL</span>
            <h2 id="verify-email-change-heading">Check your inbox.</h2>
            <p>Enter the 6-digit code sent to <strong>{{ $changeRequest->new_email }}</strong>. The code is valid for 10 minutes.</p>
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

        <form method="POST" action="{{ route('password.email-change.confirm') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label-dark" for="emailChangeCode">Verification code</label>
                <input type="text" name="code" id="emailChangeCode" class="form-control-dark" inputmode="numeric"
                       autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6"
                       placeholder="Enter 6-digit code" required autofocus>
            </div>
            <button type="submit" class="portal-submit">Verify email <i class="bi bi-check2" aria-hidden="true"></i></button>
        </form>

        <div class="portal-reset-actions">
            <a href="{{ route('password.email-change.request') }}" class="portal-link"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Change email</a>
            <a href="{{ route('login') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to sign in</a>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
