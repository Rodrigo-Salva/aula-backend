<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Comportamientos que dependen del motor de base de datos. */
class DatabaseBehaviourTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_ignores_case_and_accents(): void
    {
        $this->onlyPostgres();
        Student::create(['document' => 'AB123456', 'first_name' => 'Lucía', 'last_name' => 'Núñez', 'birth_date' => '2016-01-01', 'guardian_name' => 'Familia', 'guardian_phone' => '999999999', 'active' => true]);
        $this->asUser(User::factory()->create(['role' => 'admin']));

        foreach (['lucia', 'NUNEZ', 'ab123'] as $term) {
            $this->getJson('/api/v1/students?q='.$term)->assertOk()->assertJsonCount(1, 'data');
        }
    }

    public function test_emails_and_documents_are_unique_regardless_of_case(): void
    {
        $this->onlyPostgres();
        User::factory()->create(['email' => 'Persona@Test.local', 'password' => 'Password12345', 'role' => 'admin']);

        $this->postJson('/api/v1/auth/login', ['email' => 'persona@test.local', 'password' => 'Password12345', 'device_name' => 'test'])->assertOk();
        $this->asUser(User::factory()->create(['role' => 'admin']))
            ->postJson('/api/v1/users', ['name' => 'Otra', 'email' => 'PERSONA@test.local', 'role' => 'secretaria', 'password' => 'Password12345', 'password_confirmation' => 'Password12345'])
            ->assertJsonValidationErrors('email');
    }

    public function test_non_numeric_identifiers_are_not_found_or_ignored(): void
    {
        $this->asUser(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/v1/students/abc')->assertNotFound();
        $this->getJson('/api/v1/enrollments?year=abc')->assertOk();
        $this->getJson('/api/v1/lessons?classroom_id=abc')->assertOk();
    }

    public function test_a_second_school_can_be_created_after_the_migrations(): void
    {
        School::create(['name' => 'Otro', 'slug' => 'otro']);

        $this->assertDatabaseCount('schools', 2);
    }

    private function onlyPostgres(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requiere PostgreSQL.');
        }
    }
}
