<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use Illuminate\Http\Request;

class StudentManagementController extends Controller
{
    public function index()
    {
        $students = StudentProfile::with('user')->latest()->paginate(20);

        return view('admin.students.index', compact('students'));
    }

    public function edit($id)
    {
        $student = StudentProfile::findOrFail($id);

        return view('admin.students.edit', compact('student'));
    }

    public function update(Request $request, $id)
    {
        $student = StudentProfile::findOrFail($id);

        $request->mergeIfMissing(['programme' => $request->input('course')]);
        $data = $request->validate([
            'programme' => 'required|string|max:255',
            'year' => 'required|integer|min:1|max:4',
            'talent' => 'nullable|string|max:255',
        ]);

        $data['programme'] = StudentProfile::PROGRAMMES[$data['programme']] ?? $data['programme'];
        $student->update($data);

        return redirect()->route('coordinator.students')
            ->with('success', 'Student updated successfully');
    }
}
