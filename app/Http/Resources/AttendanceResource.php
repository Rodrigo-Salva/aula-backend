<?php

namespace App\Http\Resources;

class AttendanceResource extends ModelResource
{
    protected array $relations = [
        'classroom' => ClassroomResource::class,
        'enrollment' => EnrollmentResource::class,
    ];
}
