<?php

namespace App\Http\Resources;

class EnrollmentTransferResource extends ModelResource
{
    protected array $relations = [
        'fromClassroom' => ClassroomResource::class,
        'toClassroom' => ClassroomResource::class,
        'user' => UserResource::class,
    ];
}
