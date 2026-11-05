<?php

namespace App\Actions\Teacher;

use App\DTOs\Teacher\TeacherDto;
use App\Models\Teacher;

class CreateTeacherAction
{
    public function execute(TeacherDto $dto): Teacher
    {
        return Teacher::create($dto->attributes());
    }
}
