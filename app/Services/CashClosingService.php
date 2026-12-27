<?php

namespace App\Services;

use App\Models\CashClosing;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Consultas sobre el estado de la caja diaria. Las operaciones de cierre y reapertura son Actions. */
class CashClosingService
{
    /** @param bool $lock bloquea la fila de cierre (dentro de una transacción) para serializar con un cierre simultáneo */
    /**
     * PostgreSQL no bloquea filas inexistentes: sin este candado por colegio y fecha, un pago podría
     * colarse mientras se calcula el cierre. Se libera al terminar la transacción.
     */
    public function lockDate(string $date): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['cash:'.app(TenantContext::class)->id().':'.$date]);
        }
    }

    public function isClosed(string $date, bool $lock = false): bool
    {
        if ($lock) {
            $this->lockDate($date);
        }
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
