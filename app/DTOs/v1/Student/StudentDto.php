<?php

namespace App\DTOs\v1\Student;

use Illuminate\Foundation\Http\FormRequest;

/** Datos de un alumno, para crearlo o editarlo. */
final readonly class StudentDto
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

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self(
            $data['document'], $data['first_name'], $data['last_name'], $data['birth_date'],
            $data['guardian_name'], $data['guardian_phone'], (bool) $data['active'],
            $data['guardian_email'] ?? null, $data['address'] ?? null,
        );
    }

    public function attributes(): array
    {
        return [
            'document' => $this->document, 'first_name' => $this->firstName, 'last_name' => $this->lastName,
            'birth_date' => $this->birthDate, 'guardian_name' => $this->guardianName, 'guardian_phone' => $this->guardianPhone,
            'guardian_email' => $this->guardianEmail, 'address' => $this->address, 'active' => $this->active,
        ];
    }
}
