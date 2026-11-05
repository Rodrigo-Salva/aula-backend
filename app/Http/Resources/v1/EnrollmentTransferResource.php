<?php

namespace App\Http\Resources\v1;

class EnrollmentTransferResource extends ModelResource
{
    protected array $relations = [
        'fromClassroom' => ClassroomResource::class,
        'toClassroom' => ClassroomResource::class,
        'user' => UserResource::class,
    ];
}
