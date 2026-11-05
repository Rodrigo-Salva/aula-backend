<?php

namespace App\Actions\v1\Term;

use App\DTOs\v1\Term\ChangeTermStatusDto;
use App\Models\AcademicTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Abre, cierra o publica un bimestre. Reabrir exige un motivo y publicar exige haberlo cerrado. */
class ChangeTermStatusAction
{
    public function execute(AcademicTerm $term, ChangeTermStatusDto $dto): void
    {
        DB::transaction(function () use ($term, $dto) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($term->id);
            if ($record->status === $dto->status) {
                return;
            }
            if ($dto->status === 'published' && $record->status !== 'closed') {
                throw ValidationException::withMessages(['status' => 'Cierra el bimestre antes de publicarlo.']);
            }
            if ($dto->status === 'open' && blank($dto->reason)) {
                throw ValidationException::withMessages(['reason' => 'Indica por qué se reabre el bimestre.']);
            }
            $closing = in_array($dto->status, ['closed', 'published'], true);
            $publishing = $dto->status === 'published';
            $record->update([
                'status' => $dto->status,
                'closed_by' => $closing ? ($record->closed_by ?: $dto->userId) : null,
                'closed_at' => $closing ? ($record->closed_at ?: now()) : null,
                'published_by' => $publishing ? $dto->userId : null,
                'published_at' => $publishing ? now() : null,
                'change_reason' => $dto->reason,
            ]);
        }, 3);
    }
}
