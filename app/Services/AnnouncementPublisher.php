<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class AnnouncementPublisher
{
    public function publish(Announcement $announcement): Announcement
    {
        $recipients = $this->recipients($announcement);
        DB::transaction(function () use ($announcement, $recipients) {
            $announcement->update(['status' => 'published', 'published_at' => $announcement->published_at ?? now()]);
            foreach ($recipients as $user) {
                foreach ($announcement->channels as $channel) {
                    NotificationDelivery::firstOrCreate(
                        ['announcement_id' => $announcement->id, 'user_id' => $user->id, 'channel' => $channel],
                        ['status' => $channel === 'in_app' ? 'sent' : 'pending', 'sent_at' => $channel === 'in_app' ? now() : null],
                    );
                }
            }
        }, 3);

        if (in_array('email', $announcement->channels, true)) {
            foreach ($recipients as $user) {
                $delivery = NotificationDelivery::where(['announcement_id' => $announcement->id, 'user_id' => $user->id, 'channel' => 'email'])->firstOrFail();
                try {
                    $user->notify(new AnnouncementNotification($announcement));
                    $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
                } catch (Throwable $exception) {
                    report($exception);
                    $delivery->update(['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 500)]);
                }
            }
        }

        return $announcement->refresh();
    }

    public function recipients(Announcement $announcement): Collection
    {
        return User::query()->where('active', true)
            ->when($announcement->audience === 'staff', fn ($query) => $query->whereIn('role', ['admin', 'secretaria']))
            ->when($announcement->audience === 'teachers', fn ($query) => $query->where('role', 'docente'))
            ->when($announcement->audience === 'families', fn ($query) => $query->where('role', 'apoderado'))
            ->when($announcement->audience === 'classroom', function ($query) use ($announcement) {
                $query->where(function ($audience) use ($announcement) {
                    $audience->whereIn('role', ['admin', 'secretaria'])
                        ->orWhereHas('teacher.lessons', fn ($lessons) => $lessons->where('classroom_id', $announcement->classroom_id))
                        ->orWhereHas('students.enrollments', fn ($enrollments) => $enrollments->where('classroom_id', $announcement->classroom_id)->where('status', 'active'));
                });
            })->get();
    }
}
