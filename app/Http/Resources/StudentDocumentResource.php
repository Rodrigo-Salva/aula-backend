<?php

namespace App\Http\Resources;

class StudentDocumentResource extends ModelResource
{
    protected array $except = ['path'];

    protected array $relations = [
        'reviewer' => UserResource::class,
        'student' => StudentResource::class,
    ];
}
