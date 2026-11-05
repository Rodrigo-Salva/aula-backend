<?php

namespace App\Http\Controllers;

use App\Http\Requests\BillingReportRequest;
use App\Models\CashClosing;
use App\Services\BillingReportService;
use App\Services\CashClosingService;
use App\Support\Csv;
use Illuminate\Http\Request;

class BillingReportController extends Controller
{
    public function __construct(private BillingReportService $reports) {}

    public function index(BillingReportRequest $request)
    {
        $filters = $request->filters();
        $payments = $this->reports->payments($filters)->latest('paid_on')->latest('id')->paginate(20)->withQueryString();
        $totals = $this->reports->totalsByMethod($filters);
        $debts = $this->reports->topDebts();
        $closing = CashClosing::whereDate('closed_on', $filters['to'])->first();

        return view('billing.report', compact('filters', 'payments', 'totals', 'debts', 'closing'));
    }

    public function export(BillingReportRequest $request)
    {
        $filters = $request->filters();
        $type = $request->validated('type');

        return response()->streamDownload(function () use ($filters, $type) {
            $out = Csv::open();
            $type === 'payments' ? $this->reports->exportPayments($out, $filters) : $this->reports->exportDebts($out);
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
}
