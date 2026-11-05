<?php

namespace App\Http\Resources\v1;

class EnrollmentResource extends ModelResource
{
    protected array $relations = [
        'student' => StudentResource::class,
        'academicYear' => AcademicYearResource::class,
        'classroom' => ClassroomResource::class,
        'user' => UserResource::class,
        'charges' => ChargeResource::class,
        'grades' => GradeResource::class,
        'transfers' => EnrollmentTransferResource::class,
        'attendances' => AttendanceResource::class,
    ];

    protected function extra(): array
    {
        return [
            'code' => $this->resource->code,
        ];
    }
}
