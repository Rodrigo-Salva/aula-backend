<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fallos encontrados al usar los formularios de la interfaz. */
class FormRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_announcement_keeps_the_local_time(): void
    {
        $this->asUser(User::factory()->create(['role' => 'admin']))
            ->postJson('/api/v1/announcements', ['title' => 'Aviso', 'body' => 'Texto', 'audience' => 'all', 'channels' => ['in_app'], 'scheduled_for' => '2027-01-15T10:00', 'expires_at' => '2027-01-20T18:30'])
            ->assertSuccessful()
            ->assertJsonPath('data.scheduled_for', '2027-01-15T10:00:00-05:00')
            ->assertJsonPath('data.expires_at', '2027-01-20T18:30:00-05:00');
    }

    public function test_demo_data_includes_the_four_terms(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, AcademicYear::firstOrFail()->terms()->count());
    }

    public function test_the_bell_only_counts_unread_announcements_addressed_to_the_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->asUser($admin);
        $payload = ['body' => 'Texto', 'audience' => 'all', 'channels' => ['in_app']];
        foreach (['Primero', 'Segundo'] as $title) {
            $id = $this->postJson('/api/v1/announcements', $payload + ['title' => $title])->assertCreated()->json('data.id');
            $this->postJson("/api/v1/announcements/$id/publish")->assertOk();
        }
        $this->postJson('/api/v1/announcements', $payload + ['title' => 'Borrador'])->assertCreated();

        $unread = '/api/v1/announcements?published_only=1&unread=1';
        $this->getJson($unread)->assertOk()->assertJsonPath('meta.total', 2);
        $this->postJson("/api/v1/announcements/$id/read")->assertOk();
        $this->getJson($unread)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Primero');
    }
}
