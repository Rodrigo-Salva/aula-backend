<?php

namespace App\Http\Resources\v1;

class StudentResource extends ModelResource
{
    protected array $relations = [
        'documents' => StudentDocumentResource::class,
        'enrollments' => EnrollmentResource::class,
    ];

    protected function extra(): array
    {
        return [
            'full_name' => $this->resource->full_name,
        ];
    }
}
