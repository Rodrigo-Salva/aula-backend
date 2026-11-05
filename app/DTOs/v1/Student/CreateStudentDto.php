<?php

declare(strict_types=1);

namespace App\DTOs\v1\Student;

use App\Http\Requests\API\v1\Student\StudentRequest;

/** Datos de un alumno, para crearlo o editarlo. */
class CreateStudentDto
{
    public function __construct(
        public string $document,
        public string $firstName,
        public string $lastName,
        public string $birthDate,
        public string $guardianName,
        public string $guardianPhone,
        public bool $active,
        public ?string $guardianEmail = null,
        public ?string $address = null,
    ) {}

    public static function fromRequest(StudentRequest $request): self
    {
        $data = $request->validated();

        return new self(
            $data['document'], $data['first_name'], $data['last_name'], $data['birth_date'],
            $data['guardian_name'], $data['guardian_phone'], (bool) $data['active'],
            $data['guardian_email'] ?? null, $data['address'] ?? null,
        );
    }
}
