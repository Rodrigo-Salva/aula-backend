<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'course_id' => $this->course_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'weight' => (float) $this->weight,
            'position' => $this->position,
            'active' => $this->active,
            'criteria' => $this->whenLoaded('criteria'),
        ];
    }
}
