<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->role === 'docente') {
            return redirect()->route('grades.index');
        }
        if (auth()->user()->role === 'apoderado') {
            return redirect()->route('portal.index');
        }
        Gate::authorize('staff');

        return view('dashboard', [
            'studentsCount' => Student::where('active', true)->count(),
            'enrollmentsCount' => Enrollment::where('status', 'active')->whereHas('academicYear', fn ($q) => $q->where('is_open', true))->count(),
            'classrooms' => Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->whereHas('academicYear', fn ($q) => $q->where('is_open', true))->get(),
            'yearsCount' => AcademicYear::where('is_open', true)->count(),
            'recent' => Enrollment::with(['student', 'classroom', 'academicYear'])->latest()->limit(6)->get(),
        ]);
    }
}
