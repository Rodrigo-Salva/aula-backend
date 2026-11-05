<?php

namespace App\Actions\Course;

use App\DTOs\Course\CourseDto;
use App\Models\Course;

class UpdateCourseAction
{
    public function execute(Course $course, CourseDto $dto): Course
    {
        $course->update($dto->attributes());

        return $course;
    }
}
