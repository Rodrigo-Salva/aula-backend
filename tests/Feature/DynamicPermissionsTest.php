<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_assign_a_read_only_role(): void
    {
        app(TenantContext::class)->set(School::findOrFail(1));
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'secretaria']);
        app(TenantContext::class)->clear();
        $this->asUser($admin);

        $permissionIds = Permission::whereIn('key', ['students.view', 'enrollments.view'])->pluck('id')->all();
        $roleId = $this->postJson('/api/v1/roles', [
            'name' => 'Consulta', 'slug' => 'consulta', 'permission_ids' => $permissionIds,
        ])->assertCreated()->json('data.id');
        $this->putJson('/api/v1/users/'.$user->id.'/roles', ['role_ids' => [$roleId]])->assertOk();

        $this->asUser($user)->getJson('/api/v1/students')->assertOk();
        $this->postJson('/api/v1/students', [])->assertForbidden();
        $this->getJson('/api/v1/settings')->assertForbidden();
    }

    public function test_last_full_administrator_cannot_remove_own_admin_role(): void
    {
        app(TenantContext::class)->set(School::findOrFail(1));
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->syncLegacyRole();
        $familyRole = Role::where('slug', 'apoderado')->firstOrFail();
        app(TenantContext::class)->clear();

        $this->asUser($admin)->putJson('/api/v1/users/'.$admin->id.'/roles', ['role_ids' => [$familyRole->id]])
            ->assertJsonValidationErrors('role_ids');
    }
}
