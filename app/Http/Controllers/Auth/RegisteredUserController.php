<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'matric_no' => ['required', 'string', 'max:50', Rule::unique('student_profiles', 'matric_no')],
            'programme' => ['required', 'string', Rule::in(StudentProfile::PROGRAMMES)],
            'year' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        $username = strtolower(trim($data['username']));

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

        Auth::login($user);

        return redirect()->route('student.dashboard');
    }
}
