<?php

namespace App\Http\Resources\v1;

class AuditLogResource extends ModelResource
{
    protected array $relations = [
        'user' => UserResource::class,
    ];
}
