<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_identifiers_are_allowed_and_queries_are_scoped_by_school(): void
    {
        [$first, $second] = $this->schools();
        $context = app(TenantContext::class);

        $context->set($first);
        $firstStudent = $this->student('DNI-123456');

        $context->set($second);
        $secondStudent = $this->student('DNI-123456');

        $this->assertNotSame($firstStudent->id, $secondStudent->id);
        $this->assertSame([$secondStudent->id], Student::pluck('id')->all());

        $context->set($first);
        $this->assertSame([$firstStudent->id], Student::pluck('id')->all());
        $this->assertSame(2, DB::table('students')->where('document', 'DNI-123456')->count());
    }

    public function test_token_cannot_be_reused_on_another_school_subdomain(): void
    {
        [$first, $second] = $this->schools();
        $context = app(TenantContext::class);
        $context->set($first);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->student('DNI-111111');

        $context->set($second);
        $this->student('DNI-222222');
        $context->clear();

        $this->asUser($admin)
            ->withHeader('X-School', $second->slug)
            ->getJson('/api/v1/students')
            ->assertForbidden()
            ->assertJsonPath('message', 'La sesión no pertenece a este colegio.');

        $response = $this->withHeader('X-School', $first->slug)->getJson('/api/v1/students')->assertOk();
        $this->assertSame(['DNI-111111'], collect($response->json('data'))->pluck('document')->all());
    }

    public function test_login_only_finds_accounts_from_the_resolved_school(): void
    {
        [$first, $second] = $this->schools();
        $context = app(TenantContext::class);
        $context->set($first);
        User::factory()->create(['email' => 'shared@example.com', 'password' => 'Password123', 'role' => 'admin']);
        $context->set($second);
        User::factory()->create(['email' => 'shared@example.com', 'password' => 'OtherPass123', 'role' => 'admin']);
        $context->clear();

        $this->withHeader('X-School', $first->slug)->postJson('/api/v1/auth/login', [
            'email' => 'shared@example.com', 'password' => 'Password123', 'device_name' => 'test',
        ])->assertOk();

        $this->withHeader('X-School', $second->slug)->postJson('/api/v1/auth/login', [
            'email' => 'shared@example.com', 'password' => 'Password123', 'device_name' => 'test',
        ])->assertUnprocessable();
    }

    /** @return array{School, School} */
    private function schools(): array
    {
        $first = School::findOrFail(1);
        $second = School::create(['name' => 'Segundo Colegio', 'slug' => 'segundo']);

        return [$first, $second];
    }

    private function student(string $document): Student
    {
        return Student::create([
            'document' => $document,
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'birth_date' => '2016-01-01',
            'guardian_name' => 'María Pérez',
            'guardian_phone' => '999123456',
            'active' => true,
        ]);
    }
}
