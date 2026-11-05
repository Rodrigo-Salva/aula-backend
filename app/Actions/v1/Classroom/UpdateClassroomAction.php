<?php

declare(strict_types=1);

namespace App\Actions\v1\Classroom;

use App\DTOs\v1\Classroom\UpdateClassroomDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\ClassroomResource;
use App\Models\Classroom;
use App\Models\EnrollmentTransfer;
use App\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Edita una sección sin romper su historial de matrículas, traslados y horarios. */
class UpdateClassroomAction
{
    /** Campos que no pueden cambiar cuando la sección ya tiene historial. */
    private const IDENTITY = ['academic_year_id', 'level', 'grade', 'section'];

    protected $element;

    public function __construct(Classroom $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateClassroomDto $dto): JsonResponse
    {
        return $this
            ->updateClassroom($dto)
            ->buildResponse();
    }

    protected function updateClassroom(UpdateClassroomDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $record = Classroom::lockForUpdate()->findOrFail($this->element->id);
            if ($record->enrollments()->where('status', 'active')->count() > $dto->capacity) {
                throw ValidationException::withMessages(['capacity' => 'La capacidad no puede ser menor que las matrículas activas.']);
            }
            $attributes = [
                'academic_year_id' => $dto->academicYearId, 'level' => $dto->level, 'grade' => $dto->grade,
                'section' => $dto->section, 'capacity' => $dto->capacity, 'tutor' => $dto->tutor,
            ];
            $this->assertIdentityUnchanged($record, $attributes);
            $before = $record->courses()->pluck('courses.id')->all();
            $removed = array_diff($before, $dto->courseIds);
            if ($record->lessons()->whereIn('course_id', $removed)->exists()) {
                throw ValidationException::withMessages(['courses' => 'Retira primero las clases del horario de los cursos que deseas desasignar.']);
            }
            $record->update($attributes);
            $record->courses()->sync($dto->courseIds);
            if ($removed || array_diff($dto->courseIds, $before)) {
                Audit::record('courses_linked', $record, ['course_ids' => $before], ['course_ids' => $dto->courseIds]);
            }
        }, 3);

        return $this;
    }

    protected function hasHistory(Classroom $classroom): bool
    {
        return $classroom->enrollments()->exists()
            || EnrollmentTransfer::where('from_classroom_id', $classroom->id)->orWhere('to_classroom_id', $classroom->id)->exists()
            || $classroom->lessons()->exists();
    }

    protected function assertIdentityUnchanged(Classroom $record, array $attributes): void
    {
        if (! $this->hasHistory($record)) {
            return;
        }
        foreach (self::IDENTITY as $key) {
            if ((string) $record->$key !== (string) $attributes[$key]) {
                throw ValidationException::withMessages([$key => 'La sección tiene historial de matrículas. Conserva su año, nivel, grado y nombre.']);
            }
        }
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new ClassroomResource($this->element->refresh()->load(['academicYear', 'courses'])))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.classroom')]))
            ->build();
    }
}
