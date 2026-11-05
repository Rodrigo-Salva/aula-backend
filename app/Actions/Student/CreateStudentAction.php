<?php

namespace App\Actions\Student;

use App\DTOs\Student\StudentDto;
use App\Models\Student;

class CreateStudentAction
{
    public function execute(StudentDto $dto): Student
    {
        return Student::create($dto->attributes());
    }
}
