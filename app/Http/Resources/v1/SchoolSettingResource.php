<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolSettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
            'accent' => $this->accent,
            'document_policy' => $this->document_policy ?? 'provisional',
            'provisional_days' => $this->provisional_days ?? 30,
            'logo_url' => $this->logo_path ? url('/api/v1/school/logo') : null,
        ];
    }
}
