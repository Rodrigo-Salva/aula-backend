<?php

namespace App\Http\Resources\v1;

class AcademicYearResource extends ModelResource
{
    protected array $relations = [
        'terms' => AcademicTermResource::class,
        'classrooms' => ClassroomResource::class,
        'documentRequirements' => DocumentRequirementResource::class,
    ];
}
