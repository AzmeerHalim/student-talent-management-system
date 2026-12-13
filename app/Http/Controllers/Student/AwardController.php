<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

class AwardController extends Controller
{
    public function index()
    {
        $student = auth()->user()->studentProfile;
        abort_unless($student, 403);

        $awards = $student->awards()->with('categoryAwardDecision')->latest('award_date')->latest('id')->paginate(15);

        return view('student.awards.index', compact('awards'));
    }
}
