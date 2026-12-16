<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'email' => $this->email,
            'role' => $this->role,
            'role_label' => $this->role_label,
            'roles' => $this->roles()->get(['roles.id', 'roles.name', 'roles.slug'])->map->only(['id', 'name', 'slug']),
            'permissions' => $this->permissionKeys(),
            'active' => $this->active,
            'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
            'teacher_id' => $this->teacher_id,
            'school' => $this->school ? [
                'id' => $this->school->id,
                'name' => $this->school->name,
                'slug' => $this->school->slug,
                'timezone' => $this->school->timezone,
                'currency' => $this->school->currency,
            ] : null,
            'students' => StudentResource::collection($this->whenLoaded('students')),
            'teacher' => new TeacherResource($this->whenLoaded('teacher')),
        ];
    }
}
