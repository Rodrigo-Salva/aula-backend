<?php

declare(strict_types=1);

namespace App\Actions\v1\Course;

use App\DTOs\v1\Course\UpdateCourseDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;

class UpdateCourseAction
{
    protected $element;

    public function __construct(Course $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateCourseDto $dto): JsonResponse
    {
        return $this
            ->updateCourse($dto)
            ->buildResponse();
    }

    protected function updateCourse(UpdateCourseDto $dto): self
    {
        $this->element->name = $dto->name;
        $this->element->description = $dto->description;
        $this->element->save();

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new CourseResource($this->element))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.course')]))
            ->build();
    }
}
