<?php

namespace App\Actions\Course;

use App\DTOs\Course\CourseDto;
use App\Models\Course;

class CreateCourseAction
{
    public function execute(CourseDto $dto): Course
    {
        return Course::create($dto->attributes());
    }
}
