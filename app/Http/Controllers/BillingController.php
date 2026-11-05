<?php

namespace App\Http\Controllers;

use App\Actions\Billing\CancelChargeAction;
use App\Actions\Billing\CreateChargesAction;
use App\Actions\Billing\RegisterPaymentAction;
use App\Actions\Billing\VoidPaymentAction;
use App\DTOs\Billing\CreateChargesDto;
use App\DTOs\Billing\ReasonDto;
use App\DTOs\Billing\RegisterPaymentDto;
use App\Http\Requests\Billing\CreateChargesRequest;
use App\Http\Requests\Billing\ReasonRequest;
use App\Http\Requests\Billing\RegisterPaymentRequest;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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

    public function store(CreateChargesRequest $request, CreateChargesAction $action)
    {
        $action->execute(CreateChargesDto::fromRequest($request));

        return back()->with('success', 'Cuotas generadas.');
    }

    public function pay(RegisterPaymentRequest $request, Charge $charge, RegisterPaymentAction $action)
    {
        $payment = $action->execute($charge, RegisterPaymentDto::fromRequest($request));

        return redirect()->route('payments.receipt', $payment)->with('success', 'Pago registrado.');
    }

    public function receipt(Payment $payment)
    {
        $payment->load(['charge.enrollment.student', 'charge.enrollment.academicYear', 'user']);
        Gate::authorize('view', $payment->charge->enrollment->student);

        return view('billing.receipt', compact('payment'));
    }

    public function void(ReasonRequest $request, Payment $payment, VoidPaymentAction $action)
    {
        $action->execute($payment, ReasonDto::fromRequest($request));

        return back()->with('success', 'Pago anulado; el saldo se ha actualizado.');
    }

    public function cancel(ReasonRequest $request, Charge $charge, CancelChargeAction $action)
    {
        $action->execute($charge, ReasonDto::fromRequest($request));

        return back()->with('success', 'Cuota anulada.');
    }
}
