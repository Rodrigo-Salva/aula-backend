<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChargeResource extends JsonResource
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
            'concept' => $this->concept,
            'due_on' => $this->due_on?->format('Y-m-d'),
            'amount_cents' => $this->amount_cents,
            'base_amount_cents' => $this->base_amount_cents ?? $this->amount_cents,
            'late_fee_cents' => $this->late_fee_cents ?? 0,
            'financial_aid_id' => $this->financial_aid_id,
            'payment_agreement_id' => $this->payment_agreement_id,
            'paid_cents' => $this->paid_cents,
            'balance_cents' => $this->balance_cents,
            'status_label' => $this->status_label,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'enrollment' => new EnrollmentResource($this->whenLoaded('enrollment')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'adjustments' => $this->whenLoaded('adjustments'),
        ];
    }
}
