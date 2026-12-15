<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use BelongsToSchool;

    public const AUDIENCES = ['all', 'staff', 'teachers', 'families', 'classroom'];

    protected $fillable = ['created_by', 'classroom_id', 'title', 'body', 'audience', 'status', 'channels', 'scheduled_for', 'published_at', 'expires_at'];

    protected function casts(): array
    {
        return ['channels' => 'array', 'scheduled_for' => 'datetime', 'published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function deliveries()
    {
        return $this->hasMany(NotificationDelivery::class);
    }
}
