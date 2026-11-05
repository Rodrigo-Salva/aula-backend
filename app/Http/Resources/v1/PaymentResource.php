<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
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
            'charge_id' => $this->charge_id,
            'user_id' => $this->user_id,
            'amount_cents' => $this->amount_cents,
            'paid_on' => $this->paid_on?->format('Y-m-d'),
            'method' => $this->method,
            'reference' => $this->reference,
            'voided_at' => $this->voided_at,
            'void_reason' => $this->void_reason,
            'created_at' => $this->created_at,
            'charge' => new ChargeResource($this->whenLoaded('charge')),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
