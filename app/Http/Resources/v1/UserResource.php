<?php

namespace App\Http\Resources\v1;

class UserResource extends ModelResource
{
    protected array $relations = [
        'students' => StudentResource::class,
        'teacher' => TeacherResource::class,
    ];

    protected function extra(): array
    {
        return [
            'role_label' => $this->resource->role_label,
        ];
    }
}
