<?php

namespace App\Http\Resources;

class AcademicYearResource extends ModelResource
{
    protected array $relations = [
        'terms' => AcademicTermResource::class,
        'classrooms' => ClassroomResource::class,
        'documentRequirements' => DocumentRequirementResource::class,
    ];
}
