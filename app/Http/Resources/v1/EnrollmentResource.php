<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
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
            'code' => $this->code,
            'student_id' => $this->student_id,
            'academic_year_id' => $this->academic_year_id,
            'classroom_id' => $this->classroom_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'admission_status' => $this->admission_status,
            'notes' => $this->notes,
            'enrolled_on' => $this->enrolled_on?->format('Y-m-d'),
            'provisional_until' => $this->provisional_until?->format('Y-m-d'),
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at,
            'created_at' => $this->created_at,
            'student' => new StudentResource($this->whenLoaded('student')),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'classroom' => new ClassroomResource($this->whenLoaded('classroom')),
            'user' => new UserResource($this->whenLoaded('user')),
            'charges' => ChargeResource::collection($this->whenLoaded('charges')),
            'grades' => GradeResource::collection($this->whenLoaded('grades')),
            'competency_scores' => CompetencyScoreResource::collection($this->whenLoaded('competencyScores')),
            'transfers' => EnrollmentTransferResource::collection($this->whenLoaded('transfers')),
            'attendances' => AttendanceResource::collection($this->whenLoaded('attendances')),
        ];
    }
}
