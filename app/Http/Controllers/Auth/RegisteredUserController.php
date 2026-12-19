<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    private const USERNAME_TAKEN = 'This username is already taken. Choose another username.';

    /** Two letters then six digits, for example AI260000. */
    private const MATRIC_PATTERN = '/^[A-Z]{2}[0-9]{6}$/';

    /** UTHM SSO student mailbox: a local part followed by the student domain. */
    private const STUDENT_EMAIL_PATTERN = '/^[a-z0-9._%+-]+@student\.uthm\.edu\.my$/';

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // Normalise before validating so uniqueness and format checks see the stored form.
        $request->merge([
            'matric_no' => strtoupper(trim((string) $request->input('matric_no'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'bail', 'required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_.-]+$/',
                function ($attribute, string $value, $fail): void {
                    if ($this->usernameTaken($value)) {
                        $fail(self::USERNAME_TAKEN)->translate();
                    }
                },
            ],
            'email' => ['required', 'email', 'max:255', 'regex:'.self::STUDENT_EMAIL_PATTERN, Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'matric_no' => ['required', 'string', 'regex:'.self::MATRIC_PATTERN, Rule::unique('student_profiles', 'matric_no')],
            'programme' => ['required', 'string', Rule::in(StudentProfile::PROGRAMMES)],
            'year' => ['required', 'integer', 'min:1', 'max:4'],
        ], [
            'matric_no.regex' => __('Enter your matric number as two letters followed by six digits, for example AI260000.'),
            'email.regex' => __('Use your UTHM student email ending in @student.uthm.edu.my.'),
        ]);

        $username = strtolower(trim($data['username']));

        try {
            $user = DB::transaction(function () use ($data, $username) {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $username,
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => UserRole::Student->value,
                ]);

                StudentProfile::create([
                    'user_id' => $user->id,
                    'student_name' => $data['name'],
                    'matric_no' => $data['matric_no'],
                    'programme' => $data['programme'],
                    'year' => $data['year'],
                    'nationality' => 'Malaysian',
                    'student_status' => 'active',
                    'status' => 'active',
                    'cgpa' => null,
                    'faculty' => 'FSKTM (Faculty of Computer Science and Information Technology)',
                ]);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->usernameTaken($username)) {
                throw $exception;
            }

            throw ValidationException::withMessages(['username' => __(self::USERNAME_TAKEN)]);
        }

        Auth::login($user);

        // A mail outage must not undo the registration. The student can resend from the verification page.
        try {
            event(new Registered($user));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('verification.notice')->with('status', 'verification-link-failed');
        }

        return redirect()->route('verification.notice')->with('status', 'verification-link-sent');
    }

    private function usernameTaken(string $username): bool
    {
        return User::whereRaw('LOWER(username) = ?', [strtolower($username)])->exists();
    }
}
