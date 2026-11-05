<?php

namespace App\Http\Resources;

class ClassroomResource extends ModelResource
{
    protected array $relations = [
        'academicYear' => AcademicYearResource::class,
        'courses' => CourseResource::class,
        'lessons' => LessonResource::class,
    ];

    protected function extra(): array
    {
        return [
            'label' => $this->resource->label,
        ];
    }
}
