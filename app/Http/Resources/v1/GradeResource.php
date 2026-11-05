<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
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
            'enrollment_id' => $this->enrollment_id,
            'course_id' => $this->course_id,
            'term' => $this->term,
            'mark' => $this->mark,
            'comment' => $this->comment,
            'user_id' => $this->user_id,
            'course' => new CourseResource($this->whenLoaded('course')),
        ];
    }
}
