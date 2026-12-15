<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\CreateChargesDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\ChargeResource;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Services\FinancialChargeFactory;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Genera cuotas mensuales para una matrícula activa. Todo o nada. */
class CreateChargesAction
{
    protected $element;

    protected $charges;

    public function __construct(Charge $element)
    {
        $this->element = $element;
        $this->charges = new EloquentCollection;
    }

    public function execute(CreateChargesDto $dto): JsonResponse
    {
        return $this
            ->createCharges($dto)
            ->buildResponse();
    }

    protected function createCharges(CreateChargesDto $dto): self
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
                $this->charges->push(app(FinancialChargeFactory::class)->create($enrollment, $dto->concept, $amount, $due, $dto->userId));
            }
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(ChargeResource::collection($this->charges->load('payments')))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.charges')]))
            ->build();
    }
}
