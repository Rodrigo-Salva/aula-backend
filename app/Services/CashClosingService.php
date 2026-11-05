<?php

namespace App\Services;

use App\Models\CashClosing;
use Illuminate\Validation\ValidationException;

/** Consultas sobre el estado de la caja diaria. Las operaciones de cierre y reapertura son Actions. */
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
}
