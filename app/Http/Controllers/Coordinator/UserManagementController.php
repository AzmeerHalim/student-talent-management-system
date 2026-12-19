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
    private const STUDENT_PROFILE_FIELDS = ['matric_no', 'programme', 'year', 'skills', 'interests'];

    public function index(Request $request)
    {
        $selectedRole = $this->selectedRole($request);
        $isStudentTab = $selectedRole === UserRole::Student;
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $term = "%{$search}%";
        $users = User::where('role', $selectedRole->value)
            ->when($isStudentTab, fn ($query) => $query->with(['studentProfile' => fn ($profiles) => $profiles
                ->withCount(['achievements', 'participations', 'awards'])]))
            ->when($selectedRole === UserRole::Lecturer, fn ($query) => $query
                ->whereDoesntHave('accompanyingLecturer', fn ($profiles) => $profiles->where('is_active', false)))
            ->when($search !== '', fn ($query) => $query->where(function ($accounts) use ($term, $isStudentTab) {
                $accounts->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->when($isStudentTab, fn ($students) => $students
                        ->orWhereHas('studentProfile', fn ($profiles) => $profiles->where('matric_no', 'like', $term)));
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->appends(['role' => $selectedRole->value, 'search' => $search]);
        $roles = UserRole::cases();

        return view('coordinator.users.index', compact('users', 'roles', 'selectedRole', 'isStudentTab', 'search'));
    }

    public function create(Request $request)
    {
        $roles = UserRole::cases();
        $selectedRole = $this->selectedRole($request);

        return view('coordinator.users.create', compact('roles', 'selectedRole'));
    }

    public function store(Request $request)
    {
        $data = $this->validateAccount($request);

        DB::transaction(function () use ($data) {
            $user = User::create([
                ...Arr::except($data, self::STUDENT_PROFILE_FIELDS),
                'email_verified_at' => now(),
                // Lecturers replace the Coordinator-assigned password at first sign-in.
                'must_change_password' => $data['role'] === UserRole::Lecturer->value,
            ]);
            $this->saveRoleProfile($user, $data);
        });

        return redirect()->route('coordinator.users.index', ['role' => $data['role']])
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $roles = UserRole::cases();
        $selectedRole = $user->role;
        $profile = $user->studentProfile;

        return view('coordinator.users.edit', compact('user', 'roles', 'selectedRole', 'profile'));
    }

    public function update(Request $request, User $user)
    {
        $role = DB::transaction(function () use ($request, $user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $data = $this->validateAccount($request, $user);
            $account = Arr::except($data, self::STUDENT_PROFILE_FIELDS);

            if (empty($account['password'])) {
                unset($account['password']);
            } elseif ($account['role'] === UserRole::Lecturer->value) {
                // A password set by the Coordinator is temporary for lecturers.
                $account['must_change_password'] = true;
            }

            $user->update($account);
            $this->saveRoleProfile($user, $data);

            return $user->role;
        });

        return redirect()->route('coordinator.users.index', ['role' => $role->value])
            ->with('success', 'User updated successfully.');
    }

    private function validateAccount(Request $request, ?User $user = null): array
    {
        $isStudent = $request->input('role') === UserRole::Student->value;
        $profile = $isStudent ? $user?->studentProfile : null;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(UserRole::values())],
            ...($isStudent ? $this->studentProfileRules(provisioning: $profile === null, partial: $profile !== null) : []),
        ]);
    }

    private function studentProfileRules(bool $provisioning, bool $partial = false): array
    {
        $presence = $partial ? ['sometimes', 'required'] : ['required'];
        $rules = [
            'programme' => [...$presence, 'string', 'max:255'],
            'year' => [...$presence, 'integer', 'between:1,4'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'interests' => ['nullable', 'string', 'max:1000'],
        ];

        if ($provisioning) {
            $rules['matric_no'] = ['required', 'string', 'max:50', Rule::unique('student_profiles', 'matric_no')];
            $rules['programme'][] = Rule::in(StudentProfile::PROGRAMMES);
        }

        return $rules;
    }

    private function studentProfileData(array $data): array
    {
        $data = Arr::only($data, self::STUDENT_PROFILE_FIELDS);

        if (isset($data['programme'])) {
            $data['programme'] = StudentProfile::PROGRAMMES[$data['programme']] ?? $data['programme'];
        }

        foreach (['skills', 'interests'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = StudentProfile::parseProfileTags($data[$field]);
            }
        }

        return $data;
    }

    private function saveRoleProfile(User $user, array $data): void
    {
        if ($user->isStudent()) {
            $profile = $user->studentProfile;
            $profileData = $this->studentProfileData($data) + ['student_name' => $user->name];

            if ($profile) {
                $profile->update($profileData);
            } else {
                $user->studentProfile()->create([
                    ...$profileData,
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

        // Deleting a student cascades to their achievements, participations,
        // merit and awards, so students with records are archived instead.
        if ($user->studentProfile && self::hasStudentRecords($user->studentProfile)) {
            return back()->with('error', 'This student has activity records. Archive the student instead of deleting.');
        }

        $user->delete();

        return redirect()->route('coordinator.users.index', ['role' => $user->role->value])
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

    public function restoreStudent(StudentProfile $student)
    {
        $student->update(['student_status' => 'active']);

        return back()->with('success', 'Student restored.');
    }

    /** Whether deleting this student would remove any activity history. */
    public static function hasStudentRecords(StudentProfile $student): bool
    {
        if (isset($student->achievements_count, $student->participations_count, $student->awards_count)) {
            return $student->achievements_count + $student->participations_count + $student->awards_count > 0;
        }

        return $student->achievements()->exists()
            || $student->participations()->exists()
            || $student->awards()->exists();
    }

    public function legacyStudents()
    {
        return redirect()->route('coordinator.users.index', ['role' => UserRole::Student->value]);
    }

    public function legacyStudentEdit(int $id)
    {
        $student = StudentProfile::findOrFail($id);

        return redirect()->route('coordinator.users.edit', $student->user_id);
    }

    public function legacyStudentUpdate(Request $request, int $id)
    {
        $student = StudentProfile::findOrFail($id);
        $request->mergeIfMissing(['programme' => $request->input('course')]);
        $data = $request->validate($this->studentProfileRules(provisioning: false));
        $student->update($this->studentProfileData($data));

        return $this->legacyStudents()->with('success', 'Student updated successfully');
    }

    private function selectedRole(Request $request): UserRole
    {
        $role = $request->query('role');

        return (is_string($role) ? UserRole::tryFrom($role) : null) ?? UserRole::Student;
    }
}
