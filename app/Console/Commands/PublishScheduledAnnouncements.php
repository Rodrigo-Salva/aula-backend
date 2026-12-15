<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\School;
use App\Services\AnnouncementPublisher;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;

class PublishScheduledAnnouncements extends Command
{
    protected $signature = 'communications:publish-due';

    protected $description = 'Publica los comunicados programados cuya fecha ya llegó';

    public function handle(AnnouncementPublisher $publisher, TenantContext $context): int
    {
        $published = 0;
        foreach (School::where('status', 'active')->get() as $school) {
            $context->set($school);
            Announcement::where('status', 'scheduled')->where('scheduled_for', '<=', now())->each(function (Announcement $announcement) use ($publisher, &$published) {
                $publisher->publish($announcement);
                $published++;
            });
        }
        $context->clear();
        $this->info("Comunicados publicados: {$published}");

        return self::SUCCESS;
    }
}
