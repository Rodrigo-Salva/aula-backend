<?php

declare(strict_types=1);

namespace App\Actions\v1\Grade;

use App\DTOs\v1\Grade\SaveGradesDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Grade;
use App\Services\TeachingAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Guarda las notas de un curso y bimestre; solo mientras el bimestre está abierto. */
class SaveGradesAction
{
    protected $element;

    public function __construct(Grade $element)
    {
        $this->element = $element;
    }

    public function execute(SaveGradesDto $dto): JsonResponse
    {
        return $this
            ->saveGrades($dto)
            ->buildResponse();
    }

    protected function saveGrades(SaveGradesDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $room = Classroom::lockForUpdate()->findOrFail($dto->classroomId);
            $term = AcademicTerm::where('academic_year_id', $room->academic_year_id)->where('number', $dto->term)->lockForUpdate()->first();
            if (! $term || $term->status !== 'open') {
                throw ValidationException::withMessages(['term' => 'El bimestre está cerrado. Un administrador debe reabrirlo antes de editar notas.']);
            }
            TeachingAccess::authorize($dto->user, $room->id, $dto->courseId);
            if (! $room->courses()->whereKey($dto->courseId)->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            $members = $room->enrollments()->where('status', 'active')->pluck('id');
            foreach ($dto->rows as $enrollmentId => $row) {
                if (! $members->contains($enrollmentId)) {
                    throw ValidationException::withMessages(['rows' => 'La lista de alumnos cambió. Recárgala.']);
                }
                // Una selección vacía conserva la nota anterior.
                if (! empty($row['mark'])) {
                    Grade::updateOrCreate(
                        ['enrollment_id' => $enrollmentId, 'course_id' => $dto->courseId, 'term' => $dto->term],
                        ['mark' => $row['mark'], 'comment' => $row['comment'] ?? null, 'user_id' => $dto->user->id],
                    );
                }
            }
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withMessage(trans('custom.message.save.success', ['name' => trans('custom.attribute.grades')]))
            ->build();
    }
}
