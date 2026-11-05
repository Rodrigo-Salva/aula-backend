<?php

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\CreateChargesDto;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Genera cuotas mensuales para una matrícula activa. Todo o nada. */
class CreateChargesAction
{
    public function execute(CreateChargesDto $dto): void
    {
        $amount = Money::toCents($dto->amount);
        DB::transaction(function () use ($dto, $amount) {
            $enrollment = Enrollment::lockForUpdate()->findOrFail($dto->enrollmentId);
            if ($enrollment->status !== 'active') {
                throw ValidationException::withMessages(['enrollment_id' => 'La matrícula debe estar activa.']);
            }
            for ($i = 0; $i < $dto->installments; $i++) {
                $due = Carbon::parse($dto->dueOn)->addMonthsNoOverflow($i)->format('Y-m-d');
                if (Charge::where('enrollment_id', $enrollment->id)->where('concept', $dto->concept)->whereDate('due_on', $due)->exists()) {
                    throw ValidationException::withMessages(['concept' => 'Ya existe una cuota con ese concepto y vencimiento. No se creó ninguna cuota.']);
                }
                Charge::create(['enrollment_id' => $enrollment->id, 'concept' => $dto->concept, 'due_on' => $due, 'amount_cents' => $amount]);
            }
        }, 3);
    }
}
