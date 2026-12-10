<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password', [
            'title' => 'Forgot password | CICS E-Voting',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = $validated['email'];

        try {
            $this->issueCode($email);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'email' => 'We could not process this request right now. Please try again later.',
            ])->withInput(['email' => $email]);
        }

        $request->session()->forget(['password_reset_verified_email', 'password_reset_verified_at']);
        $request->session()->put('password_reset_email', $email);

        return redirect()->route('password.otp.challenge')->with(
            'status',
            'If this email is linked to an account, a 6-digit verification code has been sent. Check your inbox and spam folder. The code expires in 10 minutes.'
        );
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        return view('auth.verify-password-reset', [
            'title' => 'Verify password reset | CICS E-Voting',
            'email' => $email,
        ]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'digits:6']]);
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request')->withErrors([
                'code' => 'Your verification session expired. Start the password reset again.',
            ]);
        }

        $attemptKey = $this->attemptKey($email);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return back()->withErrors([
                'code' => 'Too many incorrect codes. Request a new code and try again later.',
            ])->withInput();
        }

        $hashedCode = Cache::get($this->codeKey($email));
        if (! is_string($hashedCode) || ! Hash::check($validated['code'], $hashedCode)) {
            RateLimiter::hit($attemptKey, 600);

            return back()->withErrors([
                'code' => 'That code is invalid or expired. Check the code or request a new one.',
            ])->withInput();
        }

        RateLimiter::clear($attemptKey);
        Cache::forget($this->codeKey($email));
        $request->session()->put('password_reset_verified_email', $email);
        $request->session()->put('password_reset_verified_at', now()->timestamp);

        return redirect()->route('password.otp.password');
    }

    public function resendCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        if (RateLimiter::tooManyAttempts($this->attemptKey($email), 5)) {
            return back()->withErrors([
                'code' => 'Too many incorrect codes. Please try again later.',
            ]);
        }

        try {
            $this->issueCode($email);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'code' => 'We could not send a new code right now. Please try again later.',
            ]);
        }

        $request->session()->forget(['password_reset_verified_email', 'password_reset_verified_at']);

        return back()->with('status', 'If this email is linked to an account, a new 6-digit code has been sent. It expires in 10 minutes.');
    }

    private function issueCode(string $email): void
    {
        $cacheKey = $this->codeKey($email);
        Cache::forget($cacheKey);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $code = (string) random_int(100000, 999999);
        $codeToStore = $user ? $code : (string) random_int(100000, 999999);

        if (! Cache::put($cacheKey, Hash::make($codeToStore), now()->addMinutes(10))) {
            throw new RuntimeException('Unable to store the password reset verification code.');
        }

        if (! $user) {
            return;
        }

        try {
            Mail::mailer('evoting')->to($email)->send(new PasswordResetOtp($code));
        } catch (Throwable $exception) {
            Cache::forget($cacheKey);

            throw $exception;
        }
    }

    private function codeKey(string $email): string
    {
        return 'password-reset-otp:'.hash('sha256', $email);
    }

    private function attemptKey(string $email): string
    {
        return 'password-reset-otp-attempts:'.hash('sha256', $email);
    }
}
