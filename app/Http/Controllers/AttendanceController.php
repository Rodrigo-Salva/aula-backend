<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Classroom;
use App\Services\AttendanceService;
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

    public function store(StoreAttendanceRequest $request, AttendanceService $service)
    {
        $data = $request->validated();
        $service->save($request->user(), $data['classroom_id'], $data['on_date'], $data['rows']);

        return back()->with('success', 'Asistencia guardada.');
    }
}
