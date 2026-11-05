<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function create(array $data): User
    {
        $data['teacher_id'] = $data['role'] === 'docente' ? $data['teacher_id'] : null;
        $studentIds = $data['student_ids'] ?? [];

        return DB::transaction(function () use ($data, $studentIds) {
            $user = User::create(collect($data)->except('student_ids')->all());
            if ($user->role === 'apoderado') {
                $user->students()->sync($studentIds);
                Audit::record('students_linked', $user, [], ['student_ids' => $studentIds]);
            }

            return $user;
        });
    }

    public function update(User $actor, User $user, array $data): void
    {
        $data['teacher_id'] = $data['role'] === 'docente' ? $data['teacher_id'] : null;
        DB::transaction(function () use ($actor, $user, $data) {
            // Bloqueo en orden constante para que cambios simultáneos no dejen sin administradores.
            $users = User::orderBy('id')->lockForUpdate()->get();
            $target = $users->firstWhere('id', $user->id);
            $this->assertCanChange($actor, $target, $users->where('role', 'admin')->where('active', true)->count(), $data);
            $oldEmail = $target->email;
            if ($oldEmail !== $data['email']) {
                $target->email_verified_at = null;
            }
            $target->fill($data)->save();
            if ($oldEmail !== $data['email'] || ! $target->active) {
                DB::table('password_reset_tokens')->whereIn('email', [$oldEmail, $data['email']])->delete();
            }
            if ($target->role !== 'apoderado') {
                $this->linkStudents($target, []);
            }
        }, 3);
    }

    /** Vincula los alumnos de un apoderado y registra el cambio en la auditoría. */
    public function linkStudents(User $user, array $studentIds): void
    {
        DB::transaction(function () use ($user, $studentIds) {
            $before = $user->students()->pluck('students.id')->all();
            if ($before === [] && $studentIds === []) {
                return;
            }
            $user->students()->sync($studentIds);
            Audit::record('students_linked', $user, ['student_ids' => $before], ['student_ids' => $studentIds]);
        });
    }

    private function assertCanChange(User $actor, User $target, int $activeAdmins, array $data): void
    {
        if ($target->id === $actor->id && ! $data['active']) {
            throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
        }
        if ($target->role === 'admin' && $target->active && ($data['role'] !== 'admin' || ! $data['active']) && $activeAdmins <= 1) {
            throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
        }
    }
}
