<?php

namespace App\Http\Controllers\API\v1\Enrollment;

use App\Actions\Enrollment\TransferEnrollmentAction;
use App\DTOs\Enrollment\TransferEnrollmentDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\TransferEnrollmentRequest;
use App\Http\Resources\ClassroomResource;
use App\Http\Resources\EnrollmentResource;
use App\Models\Classroom;
use App\Models\Enrollment;

class TransferController extends Controller
{
    /** Secciones a las que se puede trasladar: mismo año, nivel y grado, con su ocupación. */
    public function options(Enrollment $enrollment)
    {
        $enrollment->load('classroom');
        $rooms = Classroom::where('academic_year_id', $enrollment->academic_year_id)->where('level', $enrollment->classroom->level)->where('grade', $enrollment->classroom->grade)->whereKeyNot($enrollment->classroom_id)
            ->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->get();

        return ClassroomResource::collection($rooms);
    }

    public function store(TransferEnrollmentRequest $request, Enrollment $enrollment, TransferEnrollmentAction $action): EnrollmentResource
    {
        $action->execute($enrollment, TransferEnrollmentDto::fromRequest($request));

        return new EnrollmentResource($enrollment->refresh()->load(['student', 'classroom', 'transfers.fromClassroom', 'transfers.toClassroom']));
    }
}
