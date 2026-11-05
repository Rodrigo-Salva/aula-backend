<?php

namespace App\Actions\v1\User;

use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;

/** Reemplaza los alumnos vinculados a un apoderado y lo deja en la auditoría. */
class LinkGuardianStudentsAction
{
    public function execute(User $user, LinkGuardianStudentsDto $dto): void
    {
        DB::transaction(function () use ($user, $dto) {
            $before = $user->students()->pluck('students.id')->all();
            if ($before === [] && $dto->studentIds === []) {
                return;
            }
            $user->students()->sync($dto->studentIds);
            Audit::record('students_linked', $user, ['student_ids' => $before], ['student_ids' => $dto->studentIds]);
        });
    }
}
