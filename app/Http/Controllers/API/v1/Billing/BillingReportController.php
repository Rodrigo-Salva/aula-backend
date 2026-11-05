<?php

namespace App\Http\Controllers\API\v1\Billing;

use App\Actions\v1\Billing\CloseCashAction;
use App\Actions\v1\Billing\ReopenCashAction;
use App\DTOs\v1\Billing\CloseCashDto;
use App\DTOs\v1\Billing\ReasonDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Billing\BillingReportRequest;
use App\Http\Requests\API\v1\Billing\CloseCashRequest;
use App\Http\Requests\API\v1\Billing\ReasonRequest;
use App\Http\Resources\v1\CashClosingResource;
use App\Http\Resources\v1\ChargeResource;
use App\Http\Resources\v1\PaymentResource;
use App\Models\CashClosing;
use App\Services\BillingReportService;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;

class BillingReportController extends Controller
{
    public function __construct(private BillingReportService $reports) {}

    /** Cobros por período y método, deudas principales y estado de la caja del último día. */
    public function index(BillingReportRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $payments = $this->reports->payments($filters)->latest('paid_on')->latest('id')->paginate($this->perPage($request, 20))->withQueryString();
        $closing = CashClosing::whereDate('closed_on', $filters['to'])->first();

        return response()->json(['data' => [
            'filters' => $filters,
            'payments' => PaymentResource::collection($payments)->response()->getData(true),
            'totals' => $this->reports->totalsByMethod($filters),
            'debts' => ChargeResource::collection($this->reports->topDebts()),
            'closing' => $closing ? new CashClosingResource($closing) : null,
        ]]);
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

    public function close(CloseCashRequest $request, CloseCashAction $action): JsonResponse
    {
        $closing = $action->execute(CloseCashDto::fromRequest($request));

        return (new CashClosingResource($closing))->response()->setStatusCode(201);
    }

    public function reopen(ReasonRequest $request, CashClosing $closing, ReopenCashAction $action): CashClosingResource
    {
        $action->execute($closing, ReasonDto::fromRequest($request));

        return new CashClosingResource($closing->refresh());
    }
}
