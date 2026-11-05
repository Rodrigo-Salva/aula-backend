<?php

namespace App\Http\Resources\v1;

class ChargeResource extends ModelResource
{
    protected array $relations = [
        'enrollment' => EnrollmentResource::class,
        'payments' => PaymentResource::class,
    ];

    protected function extra(): array
    {
        return [
            'paid_cents' => $this->resource->paid_cents,
            'balance_cents' => $this->resource->balance_cents,
            'status_label' => $this->resource->status_label,
        ];
    }
}
