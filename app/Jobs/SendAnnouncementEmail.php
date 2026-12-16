<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\NotificationDelivery;
use App\Models\School;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use App\Support\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendAnnouncementEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly int $schoolId,
        public readonly int $announcementId,
        public readonly int $userId,
        public readonly int $deliveryId,
    ) {
        $this->onQueue('mail');
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(TenantContext $context): void
    {
        $school = School::query()->findOrFail($this->schoolId);
        $context->set($school);

        try {
            $announcement = Announcement::query()->findOrFail($this->announcementId);
            $user = User::query()->where('active', true)->findOrFail($this->userId);
            $delivery = NotificationDelivery::query()->findOrFail($this->deliveryId);

            $user->notifyNow(new AnnouncementNotification($announcement));
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } finally {
            $context->clear();
        }
    }

    public function failed(?Throwable $exception): void
    {
        $context = app(TenantContext::class);
        $school = School::query()->find($this->schoolId);
        if (! $school) {
            return;
        }

        $context->set($school);
        try {
            NotificationDelivery::query()->whereKey($this->deliveryId)->update([
                'status' => 'failed',
                'error' => mb_substr($exception?->getMessage() ?? 'No se pudo enviar el correo.', 0, 500),
            ]);
        } finally {
            $context->clear();
        }
    }
}
