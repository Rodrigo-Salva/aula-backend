<?php

namespace App\Http\Resources;

class GradeResource extends ModelResource
{
    protected array $relations = [
        'course' => CourseResource::class,
    ];
}
