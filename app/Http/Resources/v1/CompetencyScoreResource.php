<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetencyScoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'competency_id' => $this->competency_id, 'enrollment_id' => $this->enrollment_id,
            'term' => $this->term, 'mark' => $this->mark, 'feedback' => $this->feedback,
            'competency' => new CompetencyResource($this->whenLoaded('competency')),
        ];
    }
}
