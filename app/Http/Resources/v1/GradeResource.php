<?php

namespace App\Http\Resources\v1;

class GradeResource extends ModelResource
{
    protected array $relations = [
        'course' => CourseResource::class,
    ];
}
