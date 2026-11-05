<?php

declare(strict_types=1);

namespace App\Actions\v1\User;

use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Reemplaza los alumnos vinculados a un apoderado y lo deja en la auditoría. */
class LinkGuardianStudentsAction
{
    protected $element;

    public function __construct(User $element)
    {
        $this->element = $element;
    }

    public function execute(LinkGuardianStudentsDto $dto): JsonResponse
    {
        return $this
            ->linkStudents($dto)
            ->buildResponse();
    }

    protected function linkStudents(LinkGuardianStudentsDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $before = $this->element->students()->pluck('students.id')->all();
            if ($before === [] && $dto->studentIds === []) {
                return;
            }
            $this->element->students()->sync($dto->studentIds);
            Audit::record('students_linked', $this->element, ['student_ids' => $before], ['student_ids' => $dto->studentIds]);
        });

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new UserResource($this->element->refresh()->load('students')))
            ->withMessage(trans('custom.message.update.plural.success', ['name' => trans('custom.attribute.guardian_students')]))
            ->build();
    }
}
