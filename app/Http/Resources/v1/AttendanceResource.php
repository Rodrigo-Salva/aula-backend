<?php

namespace App\Http\Resources\v1;

class AttendanceResource extends ModelResource
{
    protected array $relations = [
        'classroom' => ClassroomResource::class,
        'enrollment' => EnrollmentResource::class,
    ];
}
