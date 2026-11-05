<?php

namespace App\Http\Resources\v1;

class StudentDocumentResource extends ModelResource
{
    protected array $except = ['path'];

    protected array $relations = [
        'reviewer' => UserResource::class,
        'student' => StudentResource::class,
    ];
}
