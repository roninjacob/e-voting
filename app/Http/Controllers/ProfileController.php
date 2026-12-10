<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'photo.uploaded' => 'The photo did not finish uploading. It may exceed the server limit; choose a smaller JPG, PNG, or WebP image.',
            'photo.max' => 'Choose an image no larger than 8 MB.',
            'photo.mimes' => 'Choose a JPG, PNG, or WebP image.',
        ]);

        $user = $request->user();
        $previousPhoto = $user->profile_photo_path;
        $updates = ['name' => $validated['name']];

        if ($request->hasFile('photo')) {
            $updates['profile_photo_path'] = $request->file('photo')->store('profile-photos', 'public');
        } elseif ($request->boolean('remove_photo') && $previousPhoto) {
            $updates['profile_photo_path'] = null;
        }

        $user->update($updates);

        if ($previousPhoto && $previousPhoto !== $user->profile_photo_path) {
            Storage::disk('public')->delete($previousPhoto);
        }

        return redirect()->route('profile.edit')->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:12', 'confirmed'],
        ], [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.min' => 'The new password must be at least 8 characters.',
            'password.max' => 'The new password may not exceed 12 characters.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ]);

        $request->user()->forceFill(['password' => $validated['password']])->save();

        return redirect()->route('profile.edit')->with('success', 'Password updated successfully.');
    }
}
