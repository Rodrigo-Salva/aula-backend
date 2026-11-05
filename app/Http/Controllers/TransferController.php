<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function create(Enrollment $enrollment)
    {
        $enrollment->load(['student', 'classroom', 'academicYear', 'transfers.fromClassroom', 'transfers.toClassroom', 'transfers.user']);
        $rooms = Classroom::where('academic_year_id', $enrollment->academic_year_id)->where('level', $enrollment->classroom->level)->where('grade', $enrollment->classroom->grade)->whereKeyNot($enrollment->classroom_id)
            ->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->get();

        return view('transfers.create', compact('enrollment', 'rooms'));
    }

    public function store(Request $request, Enrollment $enrollment, EnrollmentService $service)
    {
        $data = $request->validate(['classroom_id' => ['required', 'integer', 'exists:classrooms,id'], 'reason' => ['required', 'string', 'max:500']]);
        $service->transfer($enrollment, (int) $data['classroom_id'], $data['reason'], $request->user()->id);

        return back()->with('success', 'Traslado registrado. Se conservaron cuotas, notas e historial.');
    }
}
