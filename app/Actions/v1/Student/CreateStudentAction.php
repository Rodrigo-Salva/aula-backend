<?php

namespace App\Actions\v1\Student;

use App\DTOs\v1\Student\StudentDto;
use App\Models\Student;

class CreateStudentAction
{
    public function execute(StudentDto $dto): Student
    {
        return Student::create($dto->attributes());
    }
}
