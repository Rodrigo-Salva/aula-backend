<?php

declare(strict_types=1);

namespace App\Actions\v1\Student;

use App\DTOs\v1\Student\CreateStudentDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\StudentResource;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class CreateStudentAction
{
    protected $element;

    public function __construct(Student $element)
    {
        $this->element = $element;
    }

    public function execute(CreateStudentDto $dto): JsonResponse
    {
        return $this
            ->createStudent($dto)
            ->buildResponse();
    }

    protected function createStudent(CreateStudentDto $dto): self
    {
        $this->element->document = $dto->document;
        $this->element->first_name = $dto->firstName;
        $this->element->last_name = $dto->lastName;
        $this->element->birth_date = $dto->birthDate;
        $this->element->guardian_name = $dto->guardianName;
        $this->element->guardian_phone = $dto->guardianPhone;
        $this->element->guardian_email = $dto->guardianEmail;
        $this->element->address = $dto->address;
        $this->element->active = $dto->active;
        $this->element->save();

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new StudentResource($this->element))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.student')]))
            ->build();
    }
}
