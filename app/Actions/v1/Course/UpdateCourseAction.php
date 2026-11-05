<?php

namespace App\Actions\v1\Course;

use App\DTOs\v1\Course\CourseDto;
use App\Models\Course;

class UpdateCourseAction
{
    public function execute(Course $course, CourseDto $dto): Course
    {
        $course->update($dto->attributes());

        return $course;
    }
}
