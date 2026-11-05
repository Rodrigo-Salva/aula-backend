<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Actions\v1\Attendance\SaveAttendanceAction;
use App\DTOs\v1\Attendance\SaveAttendanceDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Attendance\SaveAttendanceRequest;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\Classroom;
use App\Services\EnrollmentTimeline;
use App\Services\TeachingAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /** Secciones a las que el usuario tiene acceso y, si se indica una, su lista del día. */
    public function index(Request $request, EnrollmentTimeline $timeline): JsonResponse
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'on_date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['on_date'] ?? now()->toDateString();
        $classroom = isset($data['classroom_id']) ? Classroom::with('academicYear')->find($data['classroom_id']) : null;
        if ($classroom) {
            TeachingAccess::authorize($request->user(), $classroom->id);
        }

        return response()->json(['data' => [
            'date' => $date,
            'classrooms' => ClassroomResource::collection(TeachingAccess::classrooms($request->user())->get()),
            'classroom' => $classroom ? new ClassroomResource($classroom) : null,
            'enrollments' => EnrollmentResource::collection($classroom ? $timeline->enrollmentsFor($classroom, $date) : collect()),
        ]]);
    }

    public function store(SaveAttendanceRequest $request, SaveAttendanceAction $action): JsonResponse
    {
        $action->execute(SaveAttendanceDto::fromRequest($request));

        return ApiResponse::createResponse()->withMessage('Asistencia guardada.')->build();
    }
}
