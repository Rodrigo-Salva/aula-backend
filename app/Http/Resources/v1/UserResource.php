<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'role_label' => $this->role_label,
            'active' => $this->active,
            'teacher_id' => $this->teacher_id,
            'students' => StudentResource::collection($this->whenLoaded('students')),
            'teacher' => new TeacherResource($this->whenLoaded('teacher')),
        ];
    }
}
