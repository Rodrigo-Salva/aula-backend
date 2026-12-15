<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CommunicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcement_is_delivered_only_to_its_audience_and_can_be_read(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $family = User::factory()->create(['role' => 'apoderado']);
        $teacherRecord = Teacher::create(['document' => 'DOC-COM-01', 'name' => 'Docente Comunicaciones', 'active' => true]);
        $teacher = User::factory()->create(['role' => 'docente', 'teacher_id' => $teacherRecord->id]);
        $this->asUser($admin);
        $id = $this->postJson('/api/v1/announcements', [
            'title' => 'Reunión de familias', 'body' => 'La reunión será el viernes a las 4 p. m.', 'audience' => 'families',
            'channels' => ['in_app', 'email'], 'expires_at' => now()->addWeek()->toIso8601String(),
        ])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/announcements/{$id}/publish")->assertOk()->assertJsonPath('data.deliveries_count', 2);
        Notification::assertSentTo($family, AnnouncementNotification::class);
        Notification::assertNotSentTo($teacher, AnnouncementNotification::class);

        $this->asUser($family)->getJson('/api/v1/announcements')->assertOk()->assertJsonPath('data.0.title', 'Reunión de familias')->assertJsonPath('data.0.read', false);
        $this->postJson("/api/v1/announcements/{$id}/read")->assertOk();
        $this->getJson('/api/v1/announcements')->assertJsonPath('data.0.read', true);
        $this->asUser($teacher)->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_scheduled_announcement_is_published_by_command_once_due(): void
    {
        Notification::fake();
        $this->travelTo('2026-11-13 10:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'secretaria']);
        $this->asUser($admin)->postJson('/api/v1/announcements', [
            'title' => 'Cierre de caja', 'body' => 'Recuerden completar el cierre diario.', 'audience' => 'staff',
            'channels' => ['in_app'], 'scheduled_for' => '2026-11-13 11:00:00',
        ])->assertCreated()->assertJsonPath('data.status', 'scheduled');
        $this->artisan('communications:publish-due')->assertSuccessful();
        $this->assertSame('scheduled', Announcement::firstOrFail()->status);

        $this->travelTo('2026-11-13 11:01:00');
        $this->artisan('communications:publish-due')->assertSuccessful();
        $this->assertSame('published', Announcement::firstOrFail()->status);
        $this->assertDatabaseCount('notification_deliveries', 2);
    }
}
