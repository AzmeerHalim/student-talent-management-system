<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function dashboard(Request $request): View
    {
        $studentId = $request->user()->studentProfile?->id;
        $upcomingActivities = Activity::query()
            ->upcomingForStudents()
            ->withCount('participations')
            ->withExists(['participations as already_joined' => fn ($query) => $query->where('student_id', $studentId)])
            ->limit(4)
            ->get();

        $joinedCategories = Category::selectable()->whereIn('id', Activity::query()
            ->whereHas('participations', fn ($query) => $query->where('student_id', $studentId))
            ->select('category_id'))->get(['id', 'name', 'official_code']);

        return view('dashboard', compact('upcomingActivities', 'joinedCategories'));
    }

    public function profile()
    {
        $student = auth()->user()->studentProfile;

        if (! $student) {
            return redirect('/dashboard')->with('error', 'Profile not found');
        }

        return view('students.profile', compact('student'));
    }

    public function editProfile()
    {
        $student = auth()->user()->studentProfile;

        if (! $student) {
            return redirect('/dashboard');
        }

        return view('students.edit-profile', compact('student'));
    }

    public function updateProfile(Request $request)
    {
        $student = $request->user()->studentProfile;

        if (! $student) {
            return redirect('/dashboard');
        }

        $data = $request->validate([
            'year' => ['required', 'integer', 'min:1', 'max:4'],
            'phone' => ['nullable', 'string', 'max:30'],

            'skills' => ['nullable', 'string', 'max:1000'],
            'interests' => ['nullable', 'string', 'max:1000'],

            // Legacy optional fields kept safe for backward compatibility
            'ic_number' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Prefer not to say'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $updateData = [
            'year' => $data['year'],
            'phone' => $data['phone'] ?? null,
        ];

        foreach (['skills', 'interests'] as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = StudentProfile::parseProfileTags($data[$field]);
            }
        }

        foreach (['ic_number', 'date_of_birth', 'gender', 'nationality', 'address', 'emergency_contact_name', 'emergency_contact_phone'] as $legacyField) {
            if (array_key_exists($legacyField, $data)) {
                $updateData[$legacyField] = $data[$legacyField];
            }
        }

        $student->update($updateData);

        return redirect()->route('profile')->with('success', 'Profile updated successfully.');
    }

    public function categoryLeaderboard(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $programme = $request->programme;

        $students = StudentProfile::with('user')
            ->when($programme, function ($query) use ($programme) {
                $query->where('programme', $programme);
            })
            ->get()
            ->map(function ($s) use ($id) {

                $s->score = $s->achievements()
                    ->where('status', 'approved')
                    ->where('category_id', $id)
                    ->sum('score');

                return $s;
            })
            ->sortByDesc('score')
            ->values();

        $programmes = StudentProfile::select('programme')->distinct()->pluck('programme');

        return view('admin.category-leaderboard', compact(
            'students',
            'category',
            'programmes',
            'programme'
        ));
    }

    public function history()
    {
        $student = auth()->user()->student;

        if (! $student) {
            return redirect('/dashboard');
        }

        return view('students.history');
    }

    public function leaderboard(Request $request)
    {
        $categories = Category::selectable()->orderBy('name')->get();
        $requestedCategory = filter_var($request->query('category_id'), FILTER_VALIDATE_INT);
        $categoryId = $requestedCategory ? $categories->firstWhere('id', $requestedCategory)?->id : null;

        $programmes = StudentProfile::whereNotNull('programme')->distinct()->pluck('programme')
            ->filter(fn (string $programme) => filled($programme))
            ->groupBy(fn (string $programme) => StudentProfile::PROGRAMMES[$programme] ?? $programme)
            ->sortKeys();
        $requestedProgramme = $request->query('programme');
        $programme = is_string($requestedProgramme)
            ? (StudentProfile::PROGRAMMES[$requestedProgramme] ?? $requestedProgramme)
            : null;
        $programme = $programmes->has($programme) ? $programme : null;

        $students = StudentProfile::with('user')
            ->when($programme !== null, fn ($query) => $query->whereIn('programme', $programmes[$programme]))
            ->get()
            ->map(function ($student) use ($categoryId) {

                $achievements = $student->achievements()
                    ->where('status', 'approved');

                // 🔥 filter by category
                if ($categoryId) {
                    $achievements->where('category_id', $categoryId);
                }

                $student->total_score = $achievements->sum('score');

                return $student;
            })
            ->sortByDesc('total_score')
            ->values();

        return view('students.leaderboard', [
            'students' => $students,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'programmes' => $programmes->keys(),
            'programme' => $programme,
        ]);
    }
}
