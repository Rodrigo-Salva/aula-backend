<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentDocumentResource extends JsonResource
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
            'student_id' => $this->student_id,
            'user_id' => $this->user_id,
            'kind' => $this->kind,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'status' => $this->status,
            'review_note' => $this->review_note,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at,
            'created_at' => $this->created_at,
            'reviewer' => new UserResource($this->whenLoaded('reviewer')),
            'student' => new StudentResource($this->whenLoaded('student')),
        ];
    }
}
