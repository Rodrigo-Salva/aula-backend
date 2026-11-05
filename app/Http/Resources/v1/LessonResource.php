<?php

namespace App\Http\Resources\v1;

class LessonResource extends ModelResource
{
    protected array $relations = [
        'teacher' => TeacherResource::class,
        'course' => CourseResource::class,
        'classroom' => ClassroomResource::class,
    ];
}
