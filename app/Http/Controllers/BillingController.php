<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 100);
        $enrollments = Enrollment::with(['student', 'academicYear', 'classroom', 'charges.payments'])
            ->when($q, fn ($query) => $query->whereHas('student', fn ($s) => $s->where(fn ($s) => $s->where('document', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('first_name', 'like', "%{$q}%"))))
            ->latest()->paginate(15)->withQueryString();

        return view('billing.index', compact('enrollments', 'q'));
    }

    public function show(Enrollment $enrollment)
    {
        $enrollment->load(['student', 'academicYear', 'classroom', 'charges' => fn ($q) => $q->orderBy('due_on'), 'charges.payments.user']);

        return view('billing.show', compact('enrollment'));
    }

    public function store(Request $request, BillingService $service)
    {
        $data = $request->validate(['enrollment_id' => ['required', 'integer', 'exists:enrollments,id'], 'concept' => ['required', 'string', 'max:100'], 'amount' => ['required', 'string'], 'due_on' => ['required', 'date_format:Y-m-d'], 'installments' => ['required', 'integer', 'between:1,12']]);
        $service->createCharges($data);

        return back()->with('success', 'Cuotas generadas.');
    }

    public function pay(Request $request, Charge $charge, BillingService $service)
    {
        $data = $request->validate(['amount' => ['required', 'string'], 'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', Rule::in(['Efectivo', 'Transferencia', 'Tarjeta', 'Yape / Plin'])], 'reference' => ['nullable', 'string', 'max:120'], 'request_id' => ['required', 'uuid']]);
        $payment = $service->pay($charge, $data, $request->user()->id);

        return redirect()->route('payments.receipt', $payment)->with('success', 'Pago registrado.');
    }

    public function receipt(Payment $payment)
    {
        $payment->load(['charge.enrollment.student', 'charge.enrollment.academicYear', 'user']);
        Gate::authorize('read-student', $payment->charge->enrollment->student);

        return view('billing.receipt', compact('payment'));
    }

    public function void(Request $request, Payment $payment, BillingService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->voidPayment($payment, $data['reason']);

        return back()->with('success', 'Pago anulado; el saldo se ha actualizado.');
    }

    public function cancel(Request $request, Charge $charge, BillingService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $service->cancelCharge($charge, $data['reason']);

        return back()->with('success', 'Cuota anulada.');
    }
}
