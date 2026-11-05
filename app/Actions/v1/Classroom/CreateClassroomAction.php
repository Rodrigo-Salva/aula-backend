<?php

declare(strict_types=1);

namespace App\Actions\v1\Classroom;

use App\DTOs\v1\Classroom\CreateClassroomDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\ClassroomResource;
use App\Models\Classroom;
use App\Services\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreateClassroomAction
{
    protected $element;

    public function __construct(Classroom $element)
    {
        $this->element = $element;
    }

    public function execute(CreateClassroomDto $dto): JsonResponse
    {
        return $this
            ->createClassroom($dto)
            ->buildResponse();
    }

    protected function createClassroom(CreateClassroomDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $this->element->academic_year_id = $dto->academicYearId;
            $this->element->level = $dto->level;
            $this->element->grade = $dto->grade;
            $this->element->section = $dto->section;
            $this->element->capacity = $dto->capacity;
            $this->element->tutor = $dto->tutor;
            $this->element->save();
            $this->element->courses()->sync($dto->courseIds);
            Audit::record('courses_linked', $this->element, [], ['course_ids' => $dto->courseIds]);
        });

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new ClassroomResource($this->element->load(['academicYear', 'courses'])))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.classroom')]))
            ->build();
    }
}
