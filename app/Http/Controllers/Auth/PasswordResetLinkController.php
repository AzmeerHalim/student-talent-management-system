<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            // A failed delivery must not leave a token that prevents an immediate retry.
            $broker = Password::broker();
            if ($user = $broker->getUser($request->only('email'))) {
                $broker->deleteToken($user);
            }

            return back()->withInput($request->only('email'))->withErrors([
                'email' => __('We could not send the reset email right now. Please try again shortly.'),
            ]);
        }

        // Use the same response for unknown accounts and recent requests to protect account privacy.
        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return back()->withInput($request->only('email'))->with('status',
                __('If an account matches that email, a password reset link has been requested. Check your inbox and spam folder.')
            );
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
