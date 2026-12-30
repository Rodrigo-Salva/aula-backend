<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicTermResource extends JsonResource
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
            'academic_year_id' => $this->academic_year_id,
            'number' => $this->number,
            'name' => $this->name,
            'starts_on' => $this->starts_on?->format('Y-m-d'),
            'ends_on' => $this->ends_on?->format('Y-m-d'),
            'status' => $this->status,
            'closed_by' => $this->closed_by,
            'closed_at' => $this->closed_at,
            'published_by' => $this->published_by,
            'published_at' => $this->published_at,
            $this->mergeWhen((bool) $request->user()?->isStaffViewer(), fn () => ['change_reason' => $this->change_reason]),
        ];
    }
}
