<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AccompanyingLecturer;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $roles = UserRole::cases();

        return view('coordinator.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = UserRole::cases();

        return view('coordinator.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $this->validateAccount($request);

        DB::transaction(function () use ($data) {
            $user = User::create([
                ...Arr::except($data, ['matric_no', 'programme', 'year']),
                'email_verified_at' => now(),
            ]);
            $this->saveRoleProfile($user, $data);
        });

        return redirect()->route('coordinator.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $roles = UserRole::cases();

        return view('coordinator.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        DB::transaction(function () use ($request, $user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $data = $this->validateAccount($request, $user);
            $account = Arr::except($data, ['matric_no', 'programme', 'year']);

            if (empty($account['password'])) {
                unset($account['password']);
            }

            $user->update($account);
            $this->saveRoleProfile($user, $data);
        });

        return redirect()->route('coordinator.users.index')
            ->with('success', 'User updated successfully.');
    }

    private function validateAccount(Request $request, ?User $user = null): array
    {
        $needsStudentProfile = $request->input('role') === UserRole::Student->value
            && ! $user?->studentProfile;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(UserRole::values())],
            'matric_no' => [
                Rule::excludeIf(! $needsStudentProfile), 'required', 'string', 'max:50',
                Rule::unique('student_profiles', 'matric_no'),
            ],
            'programme' => [Rule::excludeIf(! $needsStudentProfile), 'required', Rule::in(StudentProfile::PROGRAMMES)],
            'year' => [Rule::excludeIf(! $needsStudentProfile), 'required', 'integer', 'between:1,4'],
        ]);
    }

    private function saveRoleProfile(User $user, array $data): void
    {
        if ($user->isStudent()) {
            $profile = $user->studentProfile;

            if ($profile) {
                $profile->update(['student_name' => $user->name]);
            } else {
                $user->studentProfile()->create([
                    ...Arr::only($data, ['matric_no', 'programme', 'year']),
                    'student_name' => $user->name,
                    'faculty' => 'FSKTM (Faculty of Computer Science and Information Technology)',
                ]);
            }
        }

        if ($user->isLecturer()) {
            $profile = $user->accompanyingLecturer;
            $matchingEmail = AccompanyingLecturer::where('lecturer_email', $user->email)->lockForUpdate()->first();

            if ($matchingEmail && ($profile ? ! $matchingEmail->is($profile) : $matchingEmail->user_id !== null)) {
                throw ValidationException::withMessages(['email' => __('This email is already used by a different lecturer profile.')]);
            }

            $profile ??= $matchingEmail ?? new AccompanyingLecturer;
            $profile->fill([
                'user_id' => $user->id,
                'lecturer_name' => $user->name,
                'lecturer_email' => $user->email,
            ])->save();
        }
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete yourself.');
        }

        $user->delete();

        return redirect()->route('coordinator.users.index')
            ->with('success', 'User deleted.');
    }

    public function archiveStudent(StudentProfile $student)
    {
        $student->update(['student_status' => 'archived']);
        $user = $student->user;
        if ($user) {
            $user->update(['role' => UserRole::Student->value]);
        }

        return back()->with('success', 'Student archived.');
    }
}
