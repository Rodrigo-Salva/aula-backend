<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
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
            'classroom_id' => $this->classroom_id,
            'user_id' => $this->user_id,
            'on_date' => $this->on_date?->format('Y-m-d'),
            'status' => $this->status,
            'note' => $this->note,
            $this->mergeWhen((bool) $request->user()?->isStaffViewer(), fn () => [
                'correction_reason' => $this->correction_reason,
                'corrected_by' => $this->corrected_by,
                'corrected_at' => $this->corrected_at,
            ]),
            'classroom' => new ClassroomResource($this->whenLoaded('classroom')),
            'enrollment' => new EnrollmentResource($this->whenLoaded('enrollment')),
        ];
    }
}
