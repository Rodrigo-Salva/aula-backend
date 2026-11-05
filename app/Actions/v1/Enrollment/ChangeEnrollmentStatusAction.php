<?php

declare(strict_types=1);

namespace App\Actions\v1\Enrollment;

use App\DTOs\v1\Enrollment\ChangeEnrollmentStatusDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\ClassroomCapacity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Anula o reactiva una matrícula conservando su historial. */
class ChangeEnrollmentStatusAction
{
    protected $element;

    protected $capacity;

    public function __construct(Enrollment $element, ?ClassroomCapacity $capacity = null)
    {
        $this->element = $element;
        $this->capacity = $capacity ?? app(ClassroomCapacity::class);
    }

    public function execute(ChangeEnrollmentStatusDto $dto): JsonResponse
    {
        return $this
            ->changeStatus($dto)
            ->buildResponse();
    }

    protected function changeStatus(ChangeEnrollmentStatusDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $student = Student::lockForUpdate()->findOrFail($this->element->student_id);
            $current = Enrollment::findOrFail($this->element->id);
            $classroom = Classroom::lockForUpdate()->findOrFail($current->classroom_id);
            $year = AcademicYear::lockForUpdate()->findOrFail($this->element->academic_year_id);
            $record = Enrollment::lockForUpdate()->findOrFail($this->element->id);
            if ($record->status === $dto->status) {
                return;
            }
            if ($dto->status === 'active') {
                if (! $student->active || ! $year->is_open) {
                    throw ValidationException::withMessages(['status' => 'Para reactivar, el alumno debe estar activo y el año abierto.']);
                }
                $this->capacity->assertHasVacancy($classroom);
            }
            $cancelled = $dto->status === 'cancelled';
            $record->update(['status' => $dto->status, 'cancelled_at' => $cancelled ? now() : null, 'cancellation_reason' => $cancelled ? $dto->reason : null]);
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new EnrollmentResource($this->element->refresh()->load(['student', 'academicYear', 'classroom'])))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.enrollment')]))
            ->build();
    }
}
