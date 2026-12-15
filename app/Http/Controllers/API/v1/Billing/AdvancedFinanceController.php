<?php

namespace App\Http\Controllers\API\v1\Billing;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ChargeResource;
use App\Models\Charge;
use App\Models\ChargeAdjustment;
use App\Models\Enrollment;
use App\Models\FinancialAid;
use App\Models\PaymentAgreement;
use App\Services\FinancialChargeFactory;
use App\Support\Money;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdvancedFinanceController extends Controller
{
    public function show(Enrollment $enrollment): JsonResponse
    {
        $enrollment->load(['student', 'academicYear', 'classroom', 'charges' => fn ($query) => $query->with(['payments', 'adjustments'])->orderBy('due_on'), 'paymentAgreements.charges']);
        $aids = FinancialAid::where('student_id', $enrollment->student_id)->where('academic_year_id', $enrollment->academic_year_id)->latest()->get();

        return response()->json(['data' => [
            'enrollment_id' => $enrollment->id,
            'student' => ['id' => $enrollment->student->id, 'full_name' => $enrollment->student->full_name, 'document' => $enrollment->student->document],
            'charges' => ChargeResource::collection($enrollment->charges),
            'financial_aids' => $aids,
            'payment_agreements' => $enrollment->paymentAgreements,
            'summary' => [
                'base_cents' => $enrollment->charges->whereNull('cancelled_at')->sum('base_amount_cents'),
                'discount_cents' => abs($enrollment->charges->flatMap->adjustments->where('type', 'discount')->sum('amount_cents')),
                'late_fee_cents' => $enrollment->charges->whereNull('cancelled_at')->sum('late_fee_cents'),
                'balance_cents' => $enrollment->charges->sum('balance_cents'),
            ],
        ]]);
    }

    public function storeAid(Request $request): JsonResponse
    {
        $schoolId = app(TenantContext::class)->id();
        $data = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'type' => ['required', Rule::in(['discount', 'scholarship'])], 'percentage' => ['nullable', 'numeric', 'gt:0', 'max:100'],
            'amount' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        if (($data['percentage'] ?? null) === null && ($data['amount'] ?? null) === null || ($data['percentage'] ?? null) !== null && ($data['amount'] ?? null) !== null) {
            throw ValidationException::withMessages(['percentage' => 'Indica un porcentaje o un importe fijo, pero no ambos.']);
        }
        $overlap = FinancialAid::where('student_id', $data['student_id'])->where('academic_year_id', $data['academic_year_id'])->whereNull('revoked_at')
            ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_on' => 'Ya existe un beneficio vigente que coincide con esas fechas.']);
        }
        $aid = FinancialAid::create($data + ['amount_cents' => isset($data['amount']) ? Money::toCents($data['amount']) : null, 'approved_by' => $request->user()->id]);

        return response()->json(['message' => 'Beneficio financiero aprobado.', 'data' => $aid], 201);
    }

    public function revokeAid(Request $request, FinancialAid $financialAid): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        if (! $financialAid->revoked_at) {
            $financialAid->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id, 'revoke_reason' => $data['reason']]);
        }

        return response()->json(['message' => 'Beneficio revocado.', 'data' => $financialAid->refresh()]);
    }

    public function storeAgreement(Request $request, FinancialChargeFactory $factory): JsonResponse
    {
        $schoolId = app(TenantContext::class)->id();
        $data = $request->validate([
            'enrollment_id' => ['required', Rule::exists('enrollments', 'id')->where('school_id', $schoolId)],
            'title' => ['required', 'string', 'max:120'], 'signed_on' => ['required', 'date'], 'notes' => ['nullable', 'string', 'max:500'],
            'installments' => ['required', 'array', 'min:1', 'max:24'], 'installments.*.due_on' => ['required', 'date'],
            'installments.*.amount' => ['required', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
        ]);
        $dates = collect($data['installments'])->pluck('due_on');
        if ($dates->unique()->count() !== $dates->count()) {
            throw ValidationException::withMessages(['installments' => 'Cada cuota del convenio debe tener una fecha de vencimiento distinta.']);
        }
        $agreement = DB::transaction(function () use ($data, $request, $factory) {
            $enrollment = Enrollment::lockForUpdate()->findOrFail($data['enrollment_id']);
            if ($enrollment->status !== 'active') {
                throw ValidationException::withMessages(['enrollment_id' => 'La matrícula debe estar activa.']);
            }
            $agreement = PaymentAgreement::create(['enrollment_id' => $enrollment->id, 'created_by' => $request->user()->id, 'title' => $data['title'], 'signed_on' => $data['signed_on'], 'notes' => $data['notes'] ?? null]);
            foreach ($data['installments'] as $index => $installment) {
                $concept = $data['title'].' '.($index + 1).'/'.count($data['installments']);
                if (Charge::where('enrollment_id', $enrollment->id)->where('concept', $concept)->whereDate('due_on', $installment['due_on'])->exists()) {
                    throw ValidationException::withMessages(['installments' => 'Una cuota del convenio ya existe. No se creó el convenio.']);
                }
                $factory->create($enrollment, $concept, Money::toCents((string) $installment['amount']), $installment['due_on'], $request->user()->id, $agreement);
            }

            return $agreement;
        }, 3);

        return response()->json(['message' => 'Convenio y cronograma creados.', 'data' => $agreement->load('charges.adjustments')], 201);
    }

    public function applyLateFees(Request $request): JsonResponse
    {
        $schoolId = app(TenantContext::class)->id();
        $data = $request->validate([
            'enrollment_id' => ['nullable', Rule::exists('enrollments', 'id')->where('school_id', $schoolId)],
            'as_of' => ['required', 'date'], 'percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:90'], 'max_amount' => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
        ]);
        $cutoff = Carbon::parse($data['as_of'])->subDays($data['grace_days'])->toDateString();
        $cap = isset($data['max_amount']) ? Money::toCents((string) $data['max_amount']) : PHP_INT_MAX;
        $count = 0;
        DB::transaction(function () use ($data, $request, $cutoff, $cap, &$count) {
            Charge::query()->with('payments')->whereNull('cancelled_at')->whereDate('due_on', '<', $cutoff)
                ->when($data['enrollment_id'] ?? null, fn ($query, $id) => $query->where('enrollment_id', $id))
                ->whereDoesntHave('adjustments', fn ($query) => $query->where('type', 'late_fee'))->lockForUpdate()->get()
                ->each(function (Charge $charge) use ($data, $request, $cap, &$count) {
                    if ($charge->balance_cents < 1) {
                        return;
                    }
                    $fee = min($cap, max(1, (int) round($charge->balance_cents * (float) $data['percentage'] / 100)));
                    $charge->increment('amount_cents', $fee);
                    $charge->increment('late_fee_cents', $fee);
                    ChargeAdjustment::create(['charge_id' => $charge->id, 'user_id' => $request->user()->id, 'type' => 'late_fee', 'amount_cents' => $fee, 'reason' => 'Recargo por mora al '.$data['as_of']]);
                    $count++;
                });
        }, 3);

        return response()->json(['message' => "Se aplicaron recargos a {$count} cuotas.", 'data' => ['affected' => $count]]);
    }
}
