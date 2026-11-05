<?php

namespace App\Actions\v1\Student;

use App\DTOs\v1\Student\StudentDto;
use App\Models\Student;

class UpdateStudentAction
{
    public function execute(Student $student, StudentDto $dto): Student
    {
        $student->update($dto->attributes());

        return $student;
    }
}
