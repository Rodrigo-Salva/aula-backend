<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'level' => $this->level,
            'grade' => $this->grade,
            'section' => $this->section,
            'capacity' => $this->capacity,
            'tutor' => $this->tutor,
            'label' => $this->label,
            'occupied' => $this->whenHas('occupied'),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'courses' => CourseResource::collection($this->whenLoaded('courses')),
            'lessons' => LessonResource::collection($this->whenLoaded('lessons')),
        ];
    }
}
