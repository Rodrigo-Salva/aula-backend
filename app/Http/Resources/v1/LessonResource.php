<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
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
            'classroom_id' => $this->classroom_id,
            'course_id' => $this->course_id,
            'teacher_id' => $this->teacher_id,
            'weekday' => $this->weekday,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'teacher' => new TeacherResource($this->whenLoaded('teacher')),
            'course' => new CourseResource($this->whenLoaded('course')),
            'classroom' => new ClassroomResource($this->whenLoaded('classroom')),
        ];
    }
}
