<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentTransferResource extends JsonResource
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
            'from_classroom_id' => $this->from_classroom_id,
            'to_classroom_id' => $this->to_classroom_id,
            'user_id' => $this->user_id,
            'reason' => $this->reason,
            'occurred_on' => $this->occurred_on?->format('Y-m-d'),
            'created_at' => $this->created_at,
            'from_classroom' => new ClassroomResource($this->whenLoaded('fromClassroom')),
            'to_classroom' => new ClassroomResource($this->whenLoaded('toClassroom')),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
