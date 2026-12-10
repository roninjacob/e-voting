@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="email-change-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-envelope-at"></i></div>
            <span class="portal-card-kicker">ACCOUNT RECOVERY</span>
            <h2 id="email-change-heading">Update account email</h2>
            <p>Enter your SR code and new BatStateU school email. We will verify the new inbox, then an election administrator must approve the change.</p>
        </div>

        @if (session('status'))
        <div class="portal-success" role="status">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ session('status') }}
        </div>
        @endif

        @if ($errors->any())
        <div class="portal-error" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('password.email-change.send') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label-dark" for="recoveryStudentId">SR code</label>
                <input type="text" name="student_id" id="recoveryStudentId" class="form-control-dark" inputmode="numeric"
                       autocomplete="off" maxlength="8" value="{{ old('student_id') }}" placeholder="24-12345" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label-dark" for="newAccountEmail">New BatStateU school email</label>
                <input type="email" name="new_email" id="newAccountEmail" class="form-control-dark" autocomplete="email"
                       value="{{ old('new_email') }}" placeholder="name@g.batstate-u.edu.ph" required>
            </div>
            <button type="submit" class="portal-submit">Send verification code <i class="bi bi-envelope-arrow-up" aria-hidden="true"></i></button>
        </form>

        <div class="portal-card-note">
            <a href="{{ route('password.request') }}" class="portal-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to password recovery</a>
        </div>
    </section>
</main>
@include('components.portal_footer')
@endsection
