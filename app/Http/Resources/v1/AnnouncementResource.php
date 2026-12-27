<?php

namespace App\Http\Resources\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'body' => $this->body, 'audience' => $this->audience,
            'status' => $this->status, 'channels' => $this->channels, 'classroom_id' => $this->classroom_id,
            'scheduled_for' => $this->scheduled_for?->toIso8601String(), 'published_at' => $this->published_at, 'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at, 'creator' => new UserResource($this->whenLoaded('creator')),
            'classroom' => new ClassroomResource($this->whenLoaded('classroom')),
            'read' => $this->when(isset($this->read_by_user), (bool) ($this->read_by_user ?? false)),
            'deliveries_count' => $this->whenCounted('deliveries'),
            'reads_count' => $this->whenCounted('reads'),
        ];
    }
}
