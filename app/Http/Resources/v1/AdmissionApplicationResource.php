<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdmissionApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'status' => $this->status, 'level' => $this->level, 'grade' => $this->grade,
            'notes' => $this->notes, 'reviewed_at' => $this->reviewed_at, 'enrollment_id' => $this->enrollment_id,
            'applicant' => $this->whenLoaded('applicant', fn () => [
                'id' => $this->applicant->id, 'document' => $this->applicant->document, 'first_name' => $this->applicant->first_name,
                'last_name' => $this->applicant->last_name, 'full_name' => $this->applicant->full_name,
                'birth_date' => $this->applicant->birth_date?->toDateString(), 'guardian_name' => $this->applicant->guardian_name,
                'guardian_phone' => $this->applicant->guardian_phone, 'guardian_email' => $this->applicant->guardian_email, 'address' => $this->applicant->address,
            ]),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'evaluations' => $this->whenLoaded('evaluations'),
            'documents' => $this->whenLoaded('documents'),
            'created_at' => $this->created_at,
        ];
    }
}
