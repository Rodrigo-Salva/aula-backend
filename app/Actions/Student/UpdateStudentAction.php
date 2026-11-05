<?php

namespace App\Actions\Student;

use App\DTOs\Student\StudentDto;
use App\Models\Student;

class UpdateStudentAction
{
    public function execute(Student $student, StudentDto $dto): Student
    {
        $student->update($dto->attributes());

        return $student;
    }
}
