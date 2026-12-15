<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class SchoolProvisioner
{
    public function create(array $schoolData, array $adminData): School
    {
        return DB::transaction(function () use ($schoolData, $adminData): School {
            $school = School::create($schoolData);
            $context = app(TenantContext::class);
            $context->set($school);

            try {
                SchoolSetting::create(['name' => $school->name, 'accent' => $school->accent]);
                $this->createDefaultRoles($school);
                $admin = User::create($adminData + ['role' => 'admin', 'active' => true]);
                $admin->syncLegacyRole();
            } finally {
                $context->clear();
            }

            return $school->fresh();
        });
    }

    private function createDefaultRoles(School $school): void
    {
        $templates = [
            'admin' => Permission::pluck('id')->all(),
            'secretaria' => Permission::whereIn('key', ['students.view', 'students.manage', 'enrollments.view', 'enrollments.manage', 'billing.view', 'billing.manage', 'academic.view', 'teaching.view', 'teaching.manage', 'documents.view', 'documents.review', 'admissions.view', 'admissions.manage', 'communications.view', 'communications.manage'])->pluck('id')->all(),
            'docente' => Permission::whereIn('key', ['academic.view', 'teaching.view', 'teaching.manage', 'communications.view'])->pluck('id')->all(),
            'apoderado' => Permission::whereIn('key', ['portal.view', 'documents.view', 'communications.view'])->pluck('id')->all(),
        ];
        $names = ['admin' => 'Administrador', 'secretaria' => 'Secretaría', 'docente' => 'Docente', 'apoderado' => 'Apoderado'];
        foreach ($templates as $slug => $permissionIds) {
            $role = Role::create(['name' => $names[$slug], 'slug' => $slug, 'is_system' => true]);
            $role->permissions()->sync($permissionIds);
        }
    }
}
