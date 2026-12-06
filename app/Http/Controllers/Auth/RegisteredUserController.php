<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Models\User;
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

class RegisteredUserController extends Controller
{
    private const USERNAME_TAKEN = 'This username is already taken. Choose another username.';

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'matric_no' => ['required', 'string', 'max:50', Rule::unique('student_profiles', 'matric_no')],
            'programme' => ['required', 'string', Rule::in(StudentProfile::PROGRAMMES)],
            'year' => ['required', 'integer', 'min:1', 'max:4'],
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

        return redirect()->route('student.dashboard');
    }

    private function usernameTaken(string $username): bool
    {
        return User::whereRaw('LOWER(username) = ?', [strtolower($username)])->exists();
    }
}
