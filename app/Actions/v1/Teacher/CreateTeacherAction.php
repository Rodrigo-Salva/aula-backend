<?php

declare(strict_types=1);

namespace App\Actions\v1\Teacher;

use App\DTOs\v1\Teacher\CreateTeacherDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\TeacherResource;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;

class CreateTeacherAction
{
    protected $element;

    public function __construct(Teacher $element)
    {
        $this->element = $element;
    }

    public function execute(CreateTeacherDto $dto): JsonResponse
    {
        return $this
            ->createTeacher($dto)
            ->buildResponse();
    }

    protected function createTeacher(CreateTeacherDto $dto): self
    {
        $this->element->document = $dto->document;
        $this->element->name = $dto->name;
        $this->element->email = $dto->email;
        $this->element->phone = $dto->phone;
        $this->element->specialty = $dto->specialty;
        $this->element->active = $dto->active;
        $this->element->save();

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new TeacherResource($this->element))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.teacher')]))
            ->build();
    }
}
