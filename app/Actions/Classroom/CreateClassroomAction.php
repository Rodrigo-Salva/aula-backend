<?php

namespace App\Actions\Classroom;

use App\DTOs\Classroom\ClassroomDto;
use App\Models\Classroom;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;

class CreateClassroomAction
{
    public function execute(ClassroomDto $dto): Classroom
    {
        return DB::transaction(function () use ($dto) {
            $classroom = Classroom::create($dto->attributes());
            $classroom->courses()->sync($dto->courseIds);
            Audit::record('courses_linked', $classroom, [], ['course_ids' => $dto->courseIds]);

            return $classroom;
        });
    }
}
