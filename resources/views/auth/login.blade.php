@extends('layouts.portal')

@section('content')
<main class="portal-main portal-login-main">
    @include('components.login_intro')
    <section class="login-card portal-card" aria-labelledby="login-heading">
        <div class="portal-card-heading">
            <div class="portal-account-icon" aria-hidden="true"><i class="bi bi-person"></i></div>
            <span class="portal-card-kicker">SECURE ACCOUNT ACCESS</span>
            <h2 id="login-heading">Welcome back.</h2>
            <p>Use your account email. We’ll open the right workspace automatically.</p>
        </div>

        @if (session('status'))
        <div class="portal-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ session('status') }}
        </div>
        @endif

        @if ($errors->any())
        <div class="portal-error" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="mb-3">
                    <label class="form-label-dark" for="emailField">Account email</label>
                <div style="position:relative;">
                    <i class="bi bi-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                    <input type="email" name="email" id="emailField" class="form-control-dark" autocomplete="username" aria-describedby="loginEmailFormat"
                           style="padding-left:36px;"
                           value="{{ old('email') }}"
                           placeholder="Your student or admin email"
                           required autofocus>
                </div>
                <div id="loginEmailFormat" style="font-size:.7rem;color:var(--text-muted);margin-top:4px;">
                    A dash appears after the first 2 digits. Admin emails are accepted as entered.
                </div>
            </div>

            <div class="mb-2">
                <label class="form-label-dark" for="pwdField">Password</label>
                <div style="position:relative;">
                    <i class="bi bi-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                    <input type="password" name="password" id="pwdField" class="form-control-dark" autocomplete="current-password"
                           style="padding-left:36px;padding-right:40px;"
                           placeholder="Enter your password" required>
                    <button type="button" onclick="togglePwd(this)" aria-label="Show password" aria-pressed="false"
                            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:0;">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="login-help-row">
                <a href="{{ route('password.request') }}" class="portal-link"><i class="bi bi-key" aria-hidden="true"></i> Forgot your password?</a>
                <span>We will email you a one-time verification code.</span>
            </div>

            <button type="submit" class="portal-submit">
                Sign In <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <div class="portal-card-note">
            <span>New to the CICS community? </span>
            <a href="{{ route('register') }}" class="portal-link">Create Account</a>
        </div>

    </section>
</main>
<script>
const studentLoginEmail = document.getElementById('emailField');

function formatStudentLoginEmail(value, showTrailingDash = false) {
    const atIndex = value.indexOf('@');
    const numberPart = atIndex === -1 ? value : value.slice(0, atIndex);
    const suffix = atIndex === -1 ? '' : value.slice(atIndex);
    if (!/^\d{0,2}-?\d{0,5}$/.test(numberPart)) return value;

    const digits = numberPart.replace('-', '');
    const formatted = digits.length > 2 || (digits.length === 2 && showTrailingDash)
        ? `${digits.slice(0, 2)}-${digits.slice(2)}`
        : digits;

    return formatted + suffix;
}

if (studentLoginEmail) {
    studentLoginEmail.addEventListener('input', (event) => {
        const numberPart = studentLoginEmail.value.split('@')[0];
        const digits = numberPart.replace(/\D/g, '');
        const showTrailingDash = digits.length === 2 && (event.inputType || '').startsWith('insert');
        studentLoginEmail.value = formatStudentLoginEmail(studentLoginEmail.value, showTrailingDash);
    });
}
</script>
@include('components.portal_footer')
@endsection
