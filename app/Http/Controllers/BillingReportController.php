<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Models\Charge;
use App\Models\Payment;
use App\Services\CashClosingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BillingReportController extends Controller
{
    private const METHODS = ['Efectivo', 'Transferencia', 'Tarjeta', 'Yape / Plin'];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $paymentsQuery = $this->payments($filters);
        $payments = (clone $paymentsQuery)->latest('paid_on')->latest('id')->paginate(20)->withQueryString();
        $totals = (clone $paymentsQuery)->selectRaw('method, SUM(amount_cents) amount_cents, COUNT(*) payments_count')->groupBy('method')->get();
        $debts = Charge::with(['enrollment.student', 'payments'])->whereNull('cancelled_at')->get()
            ->filter(fn (Charge $charge) => $charge->balance_cents > 0)->sortByDesc('balance_cents')->take(25)->values();
        $closing = CashClosing::whereDate('closed_on', $filters['to'])->first();

        return view('billing.report', compact('filters', 'payments', 'totals', 'debts', 'closing'));
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $type = $request->validate(['type' => ['required', Rule::in(['payments', 'debts'])]])['type'];

        return response()->streamDownload(function () use ($filters, $type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($type === 'payments') {
                fputcsv($out, ['Recibo', 'Fecha', 'Alumno', 'Documento', 'Concepto', 'Método', 'Referencia', 'Importe', 'Cajero'], ';', '"', '');
                $this->payments($filters)->orderBy('paid_on')->lazy(200)->each(function (Payment $payment) use ($out) {
                    $this->csv($out, [$payment->code, $payment->paid_on->format('d/m/Y'), $payment->charge->enrollment->student->full_name,
                        $payment->charge->enrollment->student->document, $payment->charge->concept, $payment->method,
                        $payment->reference, number_format($payment->amount_cents / 100, 2, '.', ''), $payment->user->name]);
                });
            } else {
                fputcsv($out, ['Alumno', 'Documento', 'Concepto', 'Vencimiento', 'Importe', 'Pagado', 'Saldo', 'Estado'], ';', '"', '');
                Charge::with(['enrollment.student', 'payments'])->whereNull('cancelled_at')->lazy(200)->each(function (Charge $charge) use ($out) {
                    if ($charge->balance_cents <= 0) {
                        return;
                    }
                    $this->csv($out, [$charge->enrollment->student->full_name, $charge->enrollment->student->document, $charge->concept,
                        $charge->due_on->format('d/m/Y'), number_format($charge->amount_cents / 100, 2, '.', ''),
                        number_format($charge->paid_cents / 100, 2, '.', ''), number_format($charge->balance_cents / 100, 2, '.', ''), $charge->status_label]);
                });
            }
            fclose($out);
        }, $type.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function close(Request $request, CashClosingService $service)
    {
        $data = $request->validate(['closed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'note' => ['nullable', 'string', 'max:500']]);
        $service->close($data['closed_on'], $request->user()->id, $data['note'] ?? null);

        return back()->with('success', 'Caja cerrada. Los pagos de esa fecha quedaron bloqueados.');
    }

    public function reopen(Request $request, CashClosing $closing, CashClosingService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->reopen($closing, $request->user()->id, $data['reason']);

        return back()->with('success', 'Caja reabierta con motivo registrado.');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'method' => ['nullable', Rule::in(self::METHODS)]]);
        $data['from'] ??= now()->startOfMonth()->toDateString();
        $data['to'] ??= now()->toDateString();
        validator($data, ['to' => ['after_or_equal:from']])->validate();

        return $data;
    }

    private function payments(array $filters): Builder
    {
        return Payment::with(['charge.enrollment.student', 'user'])->whereNull('voided_at')
            ->whereBetween('paid_on', [$filters['from'], $filters['to']])
            ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('method', $method));
    }

    private function csv($out, array $row): void
    {
        $safe = array_map(fn ($value) => preg_match('/^[\s]*[=+@-]/u', (string) $value) ? "'".$value : $value, $row);
        fputcsv($out, $safe, ';', '"', '');
    }
}
