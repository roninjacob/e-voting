<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'title' => 'Set a new password | CICS E-Voting',
            'token' => $token,
            'email' => mb_strtolower((string) $request->query('email', '')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:12', 'confirmed'],
        ]);

        $status = Password::reset($validated, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Your password has been changed. You can now sign in with your new password.');
        }

        return back()->withErrors([
            'email' => 'This reset link is invalid or expired. Request a new verification code and try again.',
        ])->withInput($request->only('email'));
    }

    public function createWithOtp(Request $request): View|RedirectResponse
    {
        $email = $this->verifiedResetEmail($request);

        if (! $email) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Your verification session expired. Request a new password reset code.',
            ]);
        }

        return view('auth.reset-password-otp', [
            'title' => 'Set a new password | CICS E-Voting',
        ]);
    }

    public function updateWithOtp(Request $request): RedirectResponse
    {
        $email = $this->verifiedResetEmail($request);

        if (! $email) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Your verification session expired. Request a new password reset code.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:12', 'confirmed'],
        ]);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $this->clearOtpResetSession($request);

            return redirect()->route('password.request')->withErrors([
                'email' => 'We could not complete the password reset. Please start again.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        Password::deleteToken($user);
        event(new PasswordReset($user));
        Cache::forget('password-reset-otp:'.hash('sha256', $email));
        RateLimiter::clear('password-reset-otp-attempts:'.hash('sha256', $email));
        $this->clearOtpResetSession($request);
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Your password has been changed. You can now sign in with your new password.');
    }

    private function verifiedResetEmail(Request $request): ?string
    {
        $email = $request->session()->get('password_reset_email');
        $verifiedEmail = $request->session()->get('password_reset_verified_email');
        $verifiedAt = $request->session()->get('password_reset_verified_at');

        if (! is_string($email)
            || ! is_string($verifiedEmail)
            || ! hash_equals($email, $verifiedEmail)
            || ! is_numeric($verifiedAt)
            || (int) $verifiedAt > now()->timestamp
            || now()->timestamp - (int) $verifiedAt > 600) {
            $this->clearOtpResetSession($request);

            return null;
        }

        return $email;
    }

    private function clearOtpResetSession(Request $request): void
    {
        $request->session()->forget([
            'password_reset_email',
            'password_reset_verified_email',
            'password_reset_verified_at',
        ]);
    }
}
