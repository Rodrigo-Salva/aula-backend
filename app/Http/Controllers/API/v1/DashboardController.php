<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $openYears = fn ($q) => $q->where('is_open', true);

        return response()->json(['data' => [
            'students_count' => Student::where('active', true)->count(),
            'enrollments_count' => Enrollment::where('status', 'active')->whereHas('academicYear', $openYears)->count(),
            'open_years_count' => AcademicYear::where('is_open', true)->count(),
            'classrooms' => ClassroomResource::collection(
                Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->whereHas('academicYear', $openYears)->get()
            ),
            'recent_enrollments' => EnrollmentResource::collection(
                Enrollment::with(['student', 'classroom', 'academicYear'])->latest()->limit(6)->get()
            ),
        ]]);
    }
}
