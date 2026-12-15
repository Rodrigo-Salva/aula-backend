<?php

namespace App\Http\Controllers\API\v1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\UserResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'roles' => Role::with('permissions:id,key,name,group')->withCount('users')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('group')->orderBy('name')->get(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $role = DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'slug' => $data['slug'], 'is_system' => false]);
            $role->permissions()->sync($data['permission_ids']);

            return $role;
        });

        return response()->json(['message' => 'Rol creado.', 'data' => $role->load('permissions')], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $this->validated($request, $role);
        $keys = Permission::whereIn('id', $data['permission_ids'])->pluck('key');
        if ($role->slug === 'admin' && ! $keys->contains('settings.manage')) {
            throw ValidationException::withMessages(['permission_ids' => 'El rol administrador debe conservar la administración de configuración.']);
        }
        DB::transaction(function () use ($role, $data): void {
            $role->update(['name' => $data['name'], 'slug' => $role->is_system ? $role->slug : $data['slug']]);
            $role->permissions()->sync($data['permission_ids']);
        });

        return response()->json(['message' => 'Rol actualizado.', 'data' => $role->refresh()->load('permissions')]);
    }

    public function destroy(Role $role): JsonResponse
    {
        abort_if($role->is_system, 422, 'Los roles base no se pueden eliminar.');
        abort_if($role->users()->exists(), 422, 'Reasigna los usuarios antes de eliminar este rol.');
        $role->delete();

        return response()->json(['message' => 'Rol eliminado.']);
    }

    public function assign(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role_ids' => ['required', 'array', 'min:1'], 'role_ids.*' => ['integer', 'distinct']]);
        $roles = Role::whereKey($data['role_ids'])->with('permissions')->get();
        if ($roles->count() !== count($data['role_ids'])) {
            throw ValidationException::withMessages(['role_ids' => 'Uno de los roles no pertenece a este colegio.']);
        }
        $keepsAdministration = $roles->flatMap->permissions->contains('key', 'settings.manage');
        if ($user->hasPermission('settings.manage') && ! $keepsAdministration) {
            $otherAdmins = User::where('id', '!=', $user->id)->get()->contains(fn (User $candidate) => $candidate->hasPermission('settings.manage'));
            if (! $otherAdmins) {
                throw ValidationException::withMessages(['role_ids' => 'Debe quedar al menos un usuario con administración completa.']);
            }
        }
        $pivot = collect($data['role_ids'])->mapWithKeys(fn ($id) => [$id => ['school_id' => app(TenantContext::class)->id()]])->all();
        $user->roles()->sync($pivot);

        return response()->json(['message' => 'Roles asignados.', 'data' => new UserResource($user->refresh())]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:80', Rule::unique('roles')->where('school_id', app(TenantContext::class)->id())->ignore($role)],
            'permission_ids' => ['required', 'array', 'min:1'],
            'permission_ids.*' => ['integer', 'distinct', Rule::exists('permissions', 'id')],
        ]);
    }
}
