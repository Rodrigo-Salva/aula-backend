<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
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
            'name' => $this->name,
            // El documento y el contacto personal del docente solo los ve el personal.
            $this->mergeWhen((bool) $request->user()?->isStaffViewer(), fn () => [
                'document' => $this->document,
                'email' => $this->email,
                'phone' => $this->phone,
            ]),
            'specialty' => $this->specialty,
            'active' => $this->active,
            'lessons_count' => $this->whenCounted('lessons'),
        ];
    }
}
