<?php

namespace App\Actions\v1\Course;

use App\DTOs\v1\Course\CourseDto;
use App\Models\Course;

class CreateCourseAction
{
    public function execute(CourseDto $dto): Course
    {
        return Course::create($dto->attributes());
    }
}
