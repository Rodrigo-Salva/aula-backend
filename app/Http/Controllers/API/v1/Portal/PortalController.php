<?php

namespace App\Http\Controllers\API\v1\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\AttendanceResource;
use App\Http\Resources\v1\StudentResource;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Consulta de las familias, limitada a los alumnos vinculados a su cuenta. */
class PortalController extends Controller
{
    public function index(Request $request)
    {
        return StudentResource::collection($request->user()->students()->with('enrollments.academicYear', 'enrollments.classroom')->get());
    }

    public function show(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);
        $student->load(['enrollments' => fn ($q) => $q->latest(), 'enrollments.academicYear.terms', 'enrollments.classroom.lessons.course', 'enrollments.classroom.lessons.teacher', 'enrollments.charges.payments', 'enrollments.grades.course']);
        // Las familias nunca reciben notas de bimestres sin publicar.
        foreach ($student->enrollments as $enrollment) {
            $published = $enrollment->academicYear->terms->where('status', 'published')->pluck('number');
            $enrollment->setRelation('grades', $enrollment->grades->whereIn('term', $published)->values());
        }
        $attendance = Attendance::with('classroom', 'enrollment.academicYear')->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))->orderByDesc('on_date')->paginate($this->perPage($request, 20));

        return response()->json(['data' => [
            'student' => new StudentResource($student),
            'attendance' => AttendanceResource::collection($attendance)->response()->getData(true),
        ]]);
    }
}
