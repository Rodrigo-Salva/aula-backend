<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashClosingResource extends JsonResource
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
            'closed_on' => $this->closed_on?->format('Y-m-d'),
            'closed_by' => $this->closed_by,
            'closed_at' => $this->closed_at,
            'totals' => $this->totals,
            'note' => $this->note,
            'reopened_by' => $this->reopened_by,
            'reopened_at' => $this->reopened_at,
            'reopen_reason' => $this->reopen_reason,
            'is_closed' => $this->is_closed,
        ];
    }
}
