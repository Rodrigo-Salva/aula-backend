<?php

namespace App\Http\Resources;

class AuditLogResource extends ModelResource
{
    protected array $relations = [
        'user' => UserResource::class,
    ];
}
