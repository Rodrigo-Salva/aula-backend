<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicYearResource extends JsonResource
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
            'starts_on' => $this->starts_on?->format('Y-m-d'),
            'ends_on' => $this->ends_on?->format('Y-m-d'),
            'is_open' => $this->is_open,
            'classrooms_count' => $this->whenCounted('classrooms'),
            'terms' => AcademicTermResource::collection($this->whenLoaded('terms')),
            'classrooms' => ClassroomResource::collection($this->whenLoaded('classrooms')),
            'document_requirements' => DocumentRequirementResource::collection($this->whenLoaded('documentRequirements')),
        ];
    }
}
