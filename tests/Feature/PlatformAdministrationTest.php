<?php

namespace Tests\Feature;

use App\Models\PlatformAdmin;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use OTPHP\TOTP;
use Tests\TestCase;

class PlatformAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_provision_and_suspend_a_school(): void
    {
        $platformAdmin = PlatformAdmin::create(['name' => 'Operaciones', 'email' => 'ops@aula.test', 'password' => 'Platform123', 'active' => true]);
        Sanctum::actingAs($platformAdmin, ['*']);

        $response = $this->postJson('/api/platform/v1/schools', [
            'name' => 'Colegio Norte', 'slug' => 'norte', 'timezone' => 'America/Lima', 'accent' => '#225588',
            'admin_name' => 'Administradora Norte', 'admin_email' => 'admin@norte.test', 'admin_password' => 'AdminNorte123',
        ])->assertCreated();

        $school = School::findOrFail($response->json('data.id'));
        app(TenantContext::class)->set($school);
        $this->assertSame(4, Role::count());
        $admin = User::where('email', 'admin@norte.test')->firstOrFail();
        $this->assertTrue($admin->hasPermission('settings.manage'));
        app(TenantContext::class)->clear();

        $this->patchJson('/api/platform/v1/schools/'.$school->id.'/status', ['status' => 'suspended'])->assertOk();
        $this->withHeader('X-School', 'norte')->getJson('/api/v1/school')->assertStatus(423);
    }

    public function test_school_user_cannot_enter_platform_api(): void
    {
        $school = School::findOrFail(1);
        app(TenantContext::class)->set($school);
        $user = User::factory()->create(['role' => 'admin']);
        app(TenantContext::class)->clear();

        $this->asUser($user)->getJson('/api/platform/v1/schools')->assertForbidden();
    }

    public function test_platform_login_rejects_inactive_accounts(): void
    {
        PlatformAdmin::create(['name' => 'Operaciones', 'email' => 'ops@aula.test', 'password' => 'Platform123', 'active' => false]);

        $this->postJson('/api/platform/v1/auth/login', ['email' => 'ops@aula.test', 'password' => 'Platform123'])
            ->assertUnprocessable();
    }

    public function test_platform_admin_can_protect_the_account_with_two_factor_authentication(): void
    {
        $admin = PlatformAdmin::create(['name' => 'Operaciones', 'email' => 'ops@aula.test', 'password' => 'Platform123', 'active' => true]);
        Sanctum::actingAs($admin, ['*']);

        $setup = $this->postJson('/api/platform/v1/auth/two-factor/setup', ['current_password' => 'Platform123'])
            ->assertOk()->assertJsonStructure(['data' => ['secret', 'provisioning_uri']]);
        $code = TOTP::createFromSecret($setup->json('data.secret'))->now();
        $recoveryCodes = $this->postJson('/api/platform/v1/auth/two-factor/confirm', ['code' => $code])
            ->assertOk()->assertJsonCount(8, 'data.recovery_codes')->json('data.recovery_codes');

        $this->asGuest()->postJson('/api/platform/v1/auth/login', ['email' => $admin->email, 'password' => 'Platform123'])
            ->assertJsonValidationErrors('two_factor_code');
        $login = $this->postJson('/api/platform/v1/auth/login', ['email' => $admin->email, 'password' => 'Platform123', 'two_factor_code' => $recoveryCodes[0]])
            ->assertOk()->assertJsonPath('data.user.two_factor_enabled', true)->assertJsonMissing(['two_factor_secret']);
        $this->postJson('/api/platform/v1/auth/login', ['email' => $admin->email, 'password' => 'Platform123', 'two_factor_code' => $recoveryCodes[0]])
            ->assertJsonValidationErrors('two_factor_code');

        $this->withToken($login->json('data.token'))->deleteJson('/api/platform/v1/auth/two-factor', [
            'current_password' => 'Platform123', 'code' => TOTP::createFromSecret($setup->json('data.secret'))->now(),
        ])->assertOk();
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
    }
}
