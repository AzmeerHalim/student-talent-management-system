<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Change Password page for signed-in accounts. Accounts flagged with
 * must_change_password are held here by EnsurePasswordChanged.
 */
class AccountPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.password', [
            'mustChange' => (bool) $request->user()->must_change_password,
        ]);
    }

    public function update(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'password.different' => __('Choose a password that is different from your current one.'),
        ]);

        $user = $request->user();
        $wasForced = $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();
        $notifications->passwordChanged($user);

        if ($wasForced) {
            return redirect()->route('dashboard')->with('success', __('Your password has been changed.'));
        }

        return back()->with('status', 'password-updated');
    }
}
