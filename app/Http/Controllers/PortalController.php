<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PortalController extends Controller
{
    public function index(Request $request)
    {
        return view('portal.index', ['students' => $request->user()->students()->with('enrollments.academicYear', 'enrollments.classroom')->get()]);
    }

    public function show(Student $student)
    {
        Gate::authorize('read-student', $student);
        $student->load(['enrollments' => fn ($q) => $q->latest(), 'enrollments.academicYear', 'enrollments.classroom.lessons.course', 'enrollments.classroom.lessons.teacher', 'enrollments.charges.payments', 'enrollments.grades.course']);
        $attendance = Attendance::with('classroom', 'enrollment.academicYear')->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))->orderByDesc('on_date')->paginate(20);

        return view('portal.show', compact('student', 'attendance'));
    }
}
