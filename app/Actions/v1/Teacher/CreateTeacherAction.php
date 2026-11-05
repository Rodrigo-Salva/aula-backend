<?php

namespace App\Actions\v1\Teacher;

use App\DTOs\v1\Teacher\TeacherDto;
use App\Models\Teacher;

class CreateTeacherAction
{
    public function execute(TeacherDto $dto): Teacher
    {
        return Teacher::create($dto->attributes());
    }
}
