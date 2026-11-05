<?php

namespace App\DTOs\v1\Classroom;

use Illuminate\Foundation\Http\FormRequest;

/** Datos de una sección, para crearla o editarla. */
final readonly class ClassroomDto
{
    /** @param  int[]  $courseIds */
    public function __construct(
        public int $academicYearId,
        public string $level,
        public int $grade,
        public string $section,
        public int $capacity,
        public ?string $tutor = null,
        public array $courseIds = [],
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self(
            (int) $data['academic_year_id'], $data['level'], (int) $data['grade'], $data['section'],
            (int) $data['capacity'], $data['tutor'] ?? null, array_map('intval', $data['courses'] ?? []),
        );
    }

    public function attributes(): array
    {
        return ['academic_year_id' => $this->academicYearId, 'level' => $this->level, 'grade' => $this->grade,
            'section' => $this->section, 'capacity' => $this->capacity, 'tutor' => $this->tutor];
    }
}
