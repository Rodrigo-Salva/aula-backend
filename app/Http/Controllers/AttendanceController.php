<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\SaveAttendanceAction;
use App\DTOs\Attendance\SaveAttendanceDto;
use App\Http\Requests\Attendance\SaveAttendanceRequest;
use App\Models\Classroom;
use App\Services\EnrollmentTimeline;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'on_date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['on_date'] ?? now()->toDateString();
        $classroom = isset($data['classroom_id']) ? Classroom::with('academicYear')->find($data['classroom_id']) : null;
        if ($classroom) {
            TeachingAccess::authorize($request->user(), $classroom->id);
        }
        $enrollments = $classroom ? app(EnrollmentTimeline::class)->enrollmentsFor($classroom, $date) : collect();

        return view('attendance.index', ['classrooms' => TeachingAccess::classrooms($request->user())->get(), 'classroom' => $classroom, 'enrollments' => $enrollments, 'date' => $date]);
    }

    public function store(SaveAttendanceRequest $request, SaveAttendanceAction $action)
    {
        $action->execute(SaveAttendanceDto::fromRequest($request));

        return back()->with('success', 'Asistencia guardada.');
    }
}
