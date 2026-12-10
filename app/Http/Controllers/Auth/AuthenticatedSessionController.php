<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function createAdmin(): RedirectResponse
    {
        return redirect()->route('login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return redirect()->route('login')->withErrors(['email' => 'Invalid email or password.'])->withInput($request->only('email'));
        }

        $user = $request->user();

        if (! $user?->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'This account is inactive. Contact the election administrator.'])->withInput($request->only('email'));
        }

        if ($user->role === 'voter' && ! $user->is_verified) {
            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'Your email is verified, but an administrator must approve your student account before you can sign in.'])->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Login successful. Welcome back, '.$user->name.'!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
