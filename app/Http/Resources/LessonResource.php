<?php

namespace App\Http\Resources;

class LessonResource extends ModelResource
{
    protected array $relations = [
        'teacher' => TeacherResource::class,
        'course' => CourseResource::class,
        'classroom' => ClassroomResource::class,
    ];
}
