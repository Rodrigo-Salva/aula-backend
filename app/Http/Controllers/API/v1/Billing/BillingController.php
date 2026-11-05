<?php

namespace App\Http\Controllers\API\v1\Billing;

use App\Actions\v1\Billing\CancelChargeAction;
use App\Actions\v1\Billing\CreateChargesAction;
use App\Actions\v1\Billing\RegisterPaymentAction;
use App\Actions\v1\Billing\VoidPaymentAction;
use App\DTOs\v1\Billing\CreateChargesDto;
use App\DTOs\v1\Billing\ReasonDto;
use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Billing\CreateChargesRequest;
use App\Http\Requests\API\v1\Billing\ReasonRequest;
use App\Http\Requests\API\v1\Billing\RegisterPaymentRequest;
use App\Http\Resources\v1\ChargeResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Http\Resources\v1\PaymentResource;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BillingController extends Controller
{
    /** Estado de cuenta por matrícula. */
    public function index(Request $request)
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 100);
        $enrollments = Enrollment::with(['student', 'academicYear', 'classroom', 'charges.payments'])
            ->when($q, fn ($query) => $query->whereHas('student', fn ($s) => $s->where(fn ($s) => $s->where('document', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('first_name', 'like', "%{$q}%"))))
            ->latest()->paginate($this->perPage($request))->withQueryString();

        return EnrollmentResource::collection($enrollments);
    }

    public function show(Enrollment $enrollment): EnrollmentResource
    {
        return new EnrollmentResource($enrollment->load(['student', 'academicYear', 'classroom', 'charges' => fn ($q) => $q->orderBy('due_on'), 'charges.payments.user']));
    }

    public function store(CreateChargesRequest $request, CreateChargesAction $action): JsonResponse
    {
        $dto = CreateChargesDto::fromRequest($request);
        $action->execute($dto);
        $charges = Charge::with('payments')->where('enrollment_id', $dto->enrollmentId)->where('concept', $dto->concept)->orderBy('due_on')->get();

        return ChargeResource::collection($charges)->response()->setStatusCode(201);
    }

    public function pay(RegisterPaymentRequest $request, Charge $charge, RegisterPaymentAction $action): PaymentResource
    {
        return new PaymentResource($action->execute($charge, RegisterPaymentDto::fromRequest($request)));
    }

    /** Recibo: el personal ve cualquiera; una familia, solo los de sus alumnos. */
    public function receipt(Payment $payment): PaymentResource
    {
        $payment->load(['charge.enrollment.student', 'charge.enrollment.academicYear', 'user']);
        Gate::authorize('view', $payment->charge->enrollment->student);

        return new PaymentResource($payment);
    }

    public function void(ReasonRequest $request, Payment $payment, VoidPaymentAction $action): PaymentResource
    {
        $action->execute($payment, ReasonDto::fromRequest($request));

        return new PaymentResource($payment->refresh());
    }

    public function cancel(ReasonRequest $request, Charge $charge, CancelChargeAction $action): ChargeResource
    {
        $action->execute($charge, ReasonDto::fromRequest($request));

        return new ChargeResource($charge->refresh()->load('payments'));
    }
}
