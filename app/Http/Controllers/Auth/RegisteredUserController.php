<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterVoterRequest;
use App\Mail\RegistrationEmailOtp;
use App\Models\Block;
use App\Models\User;
use App\Services\InAppNotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['blocks' => Block::query()->orderBy('year_level')->orderBy('semester')->orderByRaw("CASE WHEN track = 'BA' THEN 0 WHEN track = 'NT' THEN 1 ELSE 2 END")->orderBy('section')->get()]);
    }

    public function sendEmailOtp(Request $request): RedirectResponse
    {
        $registration = $request->session()->get('registration_pending');

        if (! is_array($registration) || ! is_string($registration['email'] ?? null)) {
            return redirect()->route('register')->withErrors(['email' => 'Enter your student details before requesting a verification code.']);
        }

        $email = $registration['email'];
        try {
            $this->issueEmailOtp($request, $email);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('register')->withErrors([
                'email' => 'We could not send the verification code. Please try again later or contact the administrator.',
            ]);
        }
        $request->session()->put('registration_otp_email', $email);

        return redirect()->route('register')->with('otp_sent', 'A new 6-digit verification code was sent to your email. It expires in 10 minutes.');
    }

    public function verifyEmailOtp(Request $request, InAppNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);
        $email = $request->session()->get('registration_otp_email');
        $registration = $request->session()->get('registration_pending');

        if (! is_string($email) || ! is_array($registration) || ($registration['email'] ?? null) !== $email) {
            return redirect()->route('register')->withErrors(['otp' => 'Submit your student details to request a verification code first.']);
        }

        $cacheKey = $request->session()->get('registration_otp_key');
        $hashedCode = is_string($cacheKey) ? Cache::get($cacheKey) : null;

        if (! is_string($hashedCode) || ! Hash::check($validated['otp'], $hashedCode)) {
            return redirect()->route('register')->withErrors(['otp' => 'The verification code is invalid or expired. Request a new code and try again.']);
        }

        $studentId = $registration['student_id'] ?? null;

        if (! is_string($studentId) || preg_match('/^\d{2}-\d{5}$/', $studentId) !== 1) {
            $this->resetPendingRegistration($request);

            return redirect()->route('register')->withErrors(['student_id' => 'Enter your 7-digit SR code again.']);
        }

        try {
            $student = User::create([
                'name' => $registration['name'],
                'student_id' => $studentId,
                'email' => $email,
                'block_id' => $registration['block_id'],
                'password' => $registration['password'],
                'role' => 'voter',
                'is_verified' => false,
                'email_verified_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (User::query()->where('email', $email)->exists()) {
                $errors = ['email' => 'This email is already registered.'];
            } elseif (User::query()->where('student_id', $studentId)->exists()) {
                $errors = ['student_id' => 'This SR code is already registered.'];
            } else {
                throw $exception;
            }

            $this->resetPendingRegistration($request);

            return redirect()->route('register')->withErrors($errors);
        }

        $this->resetPendingRegistration($request);

        $blockName = $student->block()->value('section');
        $notifications->notifyManagers(
            'student_registration',
            'Student registration needs review',
            $student->name.' registered'.($blockName ? ' in BSIT '.$blockName : '').' and is waiting for account approval.',
            route('admin.students.index', [], false),
            relatedUserId: $student->id,
        );

        return redirect()->route('login')->with('status', 'Registration submitted. Wait for an administrator to verify your account.');
    }

    public function resetEmailVerification(Request $request): RedirectResponse
    {
        $this->resetPendingRegistration($request);

        return redirect()->route('register');
    }

    public function store(RegisterVoterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = mb_strtolower($validated['email']);
        $this->resetPendingRegistration($request);
        try {
            $this->issueEmailOtp($request, $email);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('register')->withErrors([
                'email' => 'We could not send the verification code. Please try again later or contact the administrator.',
            ]);
        }
        $request->session()->put('registration_pending', [
            'name' => $validated['name'],
            'student_id' => $validated['student_id'],
            'email' => $email,
            'block_id' => $validated['block_id'],
            'password' => Hash::make($validated['password']),
        ]);
        $request->session()->put('registration_otp_email', $email);

        return redirect()->route('register')->with('otp_sent', 'A 6-digit verification code was sent to your email. It expires in 10 minutes.');
    }

    private function issueEmailOtp(Request $request, string $email): void
    {
        $code = (string) random_int(100000, 999999);
        $cacheKey = 'registration-email-otp:'.Str::uuid();
        $otpStored = Cache::put(
            $cacheKey,
            Hash::make($code),
            now()->addMinutes(10)
        );

        if (! $otpStored) {
            throw new RuntimeException('Unable to store the registration email verification code.');
        }

        try {
            Mail::mailer('evoting')
                ->to($email)
                ->send(new RegistrationEmailOtp($code));
        } catch (Throwable $exception) {
            Cache::forget($cacheKey);

            throw $exception;
        }

        $previousKey = $request->session()->get('registration_otp_key');
        if (is_string($previousKey)) {
            Cache::forget($previousKey);
        }

        $request->session()->put('registration_otp_key', $cacheKey);
    }

    private function resetPendingRegistration(Request $request): void
    {
        $cacheKey = $request->session()->get('registration_otp_key');

        if (is_string($cacheKey)) {
            Cache::forget($cacheKey);
        }

        $request->session()->forget(['registration_pending', 'registration_otp_email', 'registration_otp_key']);
    }
}
