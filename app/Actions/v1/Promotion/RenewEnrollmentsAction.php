<?php

declare(strict_types=1);

namespace App\Actions\v1\Promotion;

use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\DTOs\v1\Promotion\RenewEnrollmentsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Services\PromotionRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Renueva todas las matrículas activas de una sección en la del siguiente grado.
 * Todo o nada: si una falla, no se renueva ninguna.
 */
class RenewEnrollmentsAction
{
    protected $element;

    protected $rules;

    protected $renewed = 0;

    public function __construct(Enrollment $element, ?PromotionRules $rules = null)
    {
        $this->element = $element;
        $this->rules = $rules ?? app(PromotionRules::class);
    }

    public function execute(RenewEnrollmentsDto $dto): JsonResponse
    {
        return $this
            ->renewEnrollments($dto)
            ->buildResponse();
    }

    protected function renewEnrollments(RenewEnrollmentsDto $dto): self
    {
        $this->renewed = DB::transaction(function () use ($dto) {
            $rooms = Classroom::with('academicYear')->whereIn('id', [$dto->sourceClassroomId, $dto->targetClassroomId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rooms->get($dto->sourceClassroomId);
            $target = $rooms->get($dto->targetClassroomId);
            if (! $source || ! $target || ! $this->rules->isNext($source, $target)) {
                throw ValidationException::withMessages(['target_id' => 'El destino debe ser el siguiente grado en un año escolar posterior.']);
            }
            if (! $target->academicYear->is_open) {
                throw ValidationException::withMessages(['target_id' => 'El año de destino está cerrado para matrículas.']);
            }
            $enrollments = Enrollment::where('classroom_id', $source->id)->where('status', 'active')->orderBy('id')->lockForUpdate()->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['source_id' => 'La sección de origen no tiene matrículas activas.']);
            }
            $occupied = Enrollment::where('classroom_id', $target->id)->where('status', 'active')->count();
            if ($occupied + $enrollments->count() > $target->capacity) {
                throw ValidationException::withMessages(['target_id' => 'No hay vacantes para renovar a todo el grupo.']);
            }
            foreach ($enrollments as $enrollment) {
                (new EnrollStudentAction(new Enrollment))->execute(EnrollStudentDto::fromArray([
                    'student_id' => $enrollment->student_id, 'classroom_id' => $target->id,
                    'enrolled_on' => $dto->enrolledOn, 'notes' => 'Renovación desde '.$source->label,
                ], $dto->userId));
            }

            return $enrollments->count();
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(['renewed' => $this->renewed])
            ->withMessage(trans('custom.message.renew.success', ['count' => $this->renewed]))
            ->build();
    }
}
