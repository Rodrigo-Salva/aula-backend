<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Payment;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BillingReportService
{
    public const METHODS = ['Efectivo', 'Transferencia', 'Tarjeta', 'Yape / Plin'];

    public function payments(array $filters): Builder
    {
        return Payment::with(['charge.enrollment.student', 'user'])->whereNull('voided_at')
            ->whereBetween('paid_on', [$filters['from'], $filters['to']])
            ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('method', $method));
    }

    public function totalsByMethod(array $filters): Collection
    {
        return $this->payments($filters)->reorder()->selectRaw('method, SUM(amount_cents) amount_cents, COUNT(*) payments_count')->groupBy('method')->get();
    }

    /** Cuotas con saldo pendiente, de mayor a menor deuda. */
    public function topDebts(int $limit = 25): Collection
    {
        $balance = 'charges.amount_cents - COALESCE((SELECT SUM(payments.amount_cents) FROM payments WHERE payments.charge_id = charges.id AND payments.voided_at IS NULL), 0)';

        return Charge::with(['enrollment.student', 'payments'])->whereNull('cancelled_at')
            ->whereRaw("($balance) > 0")->orderByRaw("($balance) DESC")->orderBy('charges.id')->limit($limit)->get();
    }

    public function exportPayments($out, array $filters): void
    {
        Csv::header($out, ['Recibo', 'Fecha', 'Alumno', 'Documento', 'Concepto', 'Método', 'Referencia', 'Importe', 'Cajero']);
        $this->payments($filters)->orderBy('paid_on')->lazy(200)->each(function (Payment $payment) use ($out) {
            $student = $payment->charge->enrollment->student;
            Csv::row($out, [$payment->code, $payment->paid_on->format('d/m/Y'), $student->full_name, $student->document,
                $payment->charge->concept, $payment->method, $payment->reference, $this->money($payment->amount_cents), $payment->user->name]);
        });
    }

    public function exportDebts($out): void
    {
        Csv::header($out, ['Alumno', 'Documento', 'Concepto', 'Vencimiento', 'Importe', 'Pagado', 'Saldo', 'Estado']);
        Charge::with(['enrollment.student', 'payments'])->whereNull('cancelled_at')->lazy(200)->each(function (Charge $charge) use ($out) {
            if ($charge->balance_cents <= 0) {
                return;
            }
            $student = $charge->enrollment->student;
            Csv::row($out, [$student->full_name, $student->document, $charge->concept, $charge->due_on->format('d/m/Y'),
                $this->money($charge->amount_cents), $this->money($charge->paid_cents), $this->money($charge->balance_cents), $charge->status_label]);
        });
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
