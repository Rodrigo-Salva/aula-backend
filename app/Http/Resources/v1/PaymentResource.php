<?php

namespace App\Http\Resources\v1;

class PaymentResource extends ModelResource
{
    protected array $except = ['request_id'];

    protected array $relations = [
        'charge' => ChargeResource::class,
        'user' => UserResource::class,
    ];

    protected function extra(): array
    {
        return [
            'code' => $this->resource->code,
        ];
    }
}
