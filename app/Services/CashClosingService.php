<?php

namespace App\Services;

use App\Models\CashClosing;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashClosingService
{
    /** @param bool $lock bloquea la fila de cierre (dentro de una transacción) para serializar con un cierre simultáneo */
    public function isClosed(string $date, bool $lock = false): bool
    {
        $query = CashClosing::whereDate('closed_on', $date);

        return $query->when($lock, fn ($q) => $q->lockForUpdate())->get()->contains(fn (CashClosing $closing) => $closing->is_closed);
    }

    /** Debe llamarse dentro de la transacción que modifica pagos de esa fecha. */
    public function assertOpen(string $date, bool $lock = true): void
    {
        if ($this->isClosed($date, $lock)) {
            throw ValidationException::withMessages(['paid_on' => 'La caja de esa fecha está cerrada. Un administrador debe reabrirla.']);
        }
    }

    public function close(string $date, int $userId, ?string $note): CashClosing
    {
        return DB::transaction(function () use ($date, $userId, $note) {
            $record = CashClosing::whereDate('closed_on', $date)->lockForUpdate()->first();
            if ($record?->is_closed) {
                throw ValidationException::withMessages(['closed_on' => 'La caja de esa fecha ya está cerrada.']);
            }
            $totals = Payment::whereDate('paid_on', $date)->whereNull('voided_at')
                ->selectRaw('method, SUM(amount_cents) AS amount_cents, COUNT(*) AS payments_count')
                ->groupBy('method')->get()->mapWithKeys(fn ($row) => [$row->method => ['amount_cents' => (int) $row->amount_cents, 'payments_count' => (int) $row->payments_count]])->all();

            return CashClosing::updateOrCreate(['closed_on' => $date], [
                'closed_by' => $userId, 'closed_at' => now(), 'totals' => $totals, 'note' => $note,
                'reopened_by' => null, 'reopened_at' => null, 'reopen_reason' => null,
            ]);
        }, 3);
    }

    public function reopen(CashClosing $closing, int $userId, string $reason): void
    {
        DB::transaction(function () use ($closing, $userId, $reason) {
            $record = CashClosing::lockForUpdate()->findOrFail($closing->id);
            if (! $record->is_closed) {
                throw ValidationException::withMessages(['reason' => 'La caja ya está abierta.']);
            }
            $record->update(['reopened_by' => $userId, 'reopened_at' => now(), 'reopen_reason' => $reason]);
        }, 3);
    }
}
