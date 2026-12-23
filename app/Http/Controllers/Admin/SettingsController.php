<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings');
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.auth()->id(),
            // Changing the sign-in email also redirects password resets, so it
            // needs the current password, like a password change.
            'current_password' => [
                Rule::requiredIf(fn () => strcasecmp((string) $request->input('email'), auth()->user()->email) !== 0),
                'nullable',
                'current_password',
            ],
        ], [
            'current_password.required' => __('Enter your current password to change your email.'),
        ]);

        auth()->user()->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return redirect()->route('coordinator.settings')
            ->with('success', 'Profile updated successfully');
    }
}
