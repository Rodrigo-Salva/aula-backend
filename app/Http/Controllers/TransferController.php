<?php

namespace App\Http\Controllers;

use App\Actions\Enrollment\TransferEnrollmentAction;
use App\DTOs\Enrollment\TransferEnrollmentDto;
use App\Http\Requests\Enrollment\TransferEnrollmentRequest;
use App\Models\Classroom;
use App\Models\Enrollment;

class TransferController extends Controller
{
    public function create(Enrollment $enrollment)
    {
        $enrollment->load(['student', 'classroom', 'academicYear', 'transfers.fromClassroom', 'transfers.toClassroom', 'transfers.user']);
        $rooms = Classroom::where('academic_year_id', $enrollment->academic_year_id)->where('level', $enrollment->classroom->level)->where('grade', $enrollment->classroom->grade)->whereKeyNot($enrollment->classroom_id)
            ->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->get();

        return view('transfers.create', compact('enrollment', 'rooms'));
    }

    public function store(TransferEnrollmentRequest $request, Enrollment $enrollment, TransferEnrollmentAction $action)
    {
        $action->execute($enrollment, TransferEnrollmentDto::fromRequest($request));

        return back()->with('success', 'Traslado registrado. Se conservaron cuotas, notas e historial.');
    }
}
