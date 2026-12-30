<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToSchool;
use App\Notifications\ResetPasswordNotification;
use App\Support\Tenancy\TenantContext;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'active', 'teacher_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    public const ROLES = ['admin', 'secretaria', 'apoderado', 'docente'];

    protected $attributes = ['active' => true];

    private const LEGACY_PERMISSIONS = [
        'admin' => ['*'],
        'secretaria' => ['students.view', 'students.manage', 'enrollments.view', 'enrollments.manage', 'billing.view', 'billing.manage', 'academic.view', 'teaching.view', 'teaching.manage', 'documents.view', 'documents.review', 'admissions.view', 'admissions.manage', 'communications.view', 'communications.manage'],
        'docente' => ['academic.view', 'teaching.view', 'teaching.manage', 'communications.view'],
        'apoderado' => ['portal.view', 'documents.view', 'communications.view'],
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /** Evita que dos colegios que usan el mismo correo compartan tokens de recuperación. */
    public function getEmailForPasswordReset(): string
    {
        return $this->school_id.'|'.$this->email;
    }

    /** Administración o secretaría. */
    public function isStaff(): bool
    {
        return $this->hasPermission('students.view') && $this->hasPermission('enrollments.view');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class)
            ->withPivotValue('school_id', app(TenantContext::class)->id() ?? $this->school_id ?? 1);
    }

    public function hasRole(string $slug): bool
    {
        if (! $this->exists) {
            return $this->role === $slug;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('slug', $slug);
        }

        return $this->roles()->where('slug', $slug)->exists() || $this->role === $slug;
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->exists) {
            $legacy = self::LEGACY_PERMISSIONS[$this->role] ?? [];

            return in_array('*', $legacy, true) || in_array($permission, $legacy, true);
        }

        $hasConfiguredRoles = $this->roles()->exists();
        if ($hasConfiguredRoles && $this->roles()->whereHas('permissions', fn ($query) => $query->where('key', $permission))->exists()) {
            return true;
        }
        if ($hasConfiguredRoles) {
            return false;
        }

        $legacy = self::LEGACY_PERMISSIONS[$this->role] ?? [];

        return in_array('*', $legacy, true) || in_array($permission, $legacy, true);
    }

    public function permissionKeys(): array
    {
        if (! $this->exists) {
            return self::LEGACY_PERMISSIONS[$this->role] ?? [];
        }

        if ($this->roles()->exists()) {
            return Permission::query()->whereHas('roles.users', fn ($query) => $query->whereKey($this->id))->pluck('key')->unique()->values()->all();
        }

        return self::LEGACY_PERMISSIONS[$this->role] ?? [];
    }

    /** Personal del colegio: ve datos internos que las familias no reciben. */
    public function isStaffViewer(): bool
    {
        return $this->hasPermission('students.view') || $this->hasPermission('teaching.view') || $this->hasPermission('academic.manage');
    }

    /** Permisos que otorga un perfil base en este colegio. */
    public static function permissionKeysForRole(string $slug): array
    {
        $role = Role::query()->where('slug', $slug)->first();

        return $role ? $role->permissions()->pluck('key')->all() : (self::LEGACY_PERMISSIONS[$slug] ?? []);
    }

    /** Solo se pueden otorgar permisos que uno ya tiene; la administración completa, todos. */
    public function canGrant(array $keys): bool
    {
        return $this->hasPermission('settings.manage')
            || collect($keys)->every(fn (string $key) => $this->hasPermission($key));
    }

    public function syncLegacyRole(): void
    {
        $role = Role::query()->where('slug', $this->role)->first();
        if ($role) {
            $this->roles()->sync([$role->id => ['school_id' => $this->school_id]]);
        }
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'guardian_student')
            ->withPivotValue('school_id', app(TenantContext::class)->id() ?? $this->school_id ?? 1);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return ($this->exists ? $this->roles()->value('name') : null)
            ?? ['admin' => 'Administrador', 'secretaria' => 'Secretaría', 'apoderado' => 'Apoderado', 'docente' => 'Docente'][$this->role]
            ?? 'Usuario';
    }

    /** @use HasFactory<UserFactory> */
    use BelongsToSchool, HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
