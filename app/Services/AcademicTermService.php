<?php

namespace App\Services;

use App\Models\AcademicTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTermService
{
    public function changeStatus(AcademicTerm $term, string $status, int $userId, ?string $reason): void
    {
        DB::transaction(function () use ($term, $status, $userId, $reason) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($term->id);
            if ($record->status === $status) {
                return;
            }
            if ($status === 'published' && $record->status !== 'closed') {
                throw ValidationException::withMessages(['status' => 'Cierra el bimestre antes de publicarlo.']);
            }
            if ($status === 'open' && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Indica por qué se reabre el bimestre.']);
            }
            $record->update([
                'status' => $status,
                'closed_by' => in_array($status, ['closed', 'published'], true) ? ($record->closed_by ?: $userId) : null,
                'closed_at' => in_array($status, ['closed', 'published'], true) ? ($record->closed_at ?: now()) : null,
                'published_by' => $status === 'published' ? $userId : null,
                'published_at' => $status === 'published' ? now() : null,
                'change_reason' => $reason,
            ]);
        }, 3);
    }
}
