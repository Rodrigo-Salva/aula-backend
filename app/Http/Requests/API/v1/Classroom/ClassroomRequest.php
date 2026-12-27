<?php

namespace App\Http\Requests\API\v1\Classroom;

use App\Support\Tenancy\SchoolRule;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y edición de secciones. */
class ClassroomRequest extends FormRequest
{
    public const LEVELS = ['Inicial', 'Primaria', 'Secundaria'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $classroom = $this->route('classroom');
        $maxGrade = $this->input('level') === 'Primaria' ? 6 : 5;
        $minGrade = $this->input('level') === 'Inicial' ? 3 : 1;

        return [
            'academic_year_id' => ['required', SchoolRule::exists('academic_years')],
            'level' => ['required', Rule::in(self::LEVELS)],
            'grade' => ['required', 'integer', 'min:'.$minGrade, 'max:'.$maxGrade],
            'section' => ['required', 'string', 'max:10', Rule::unique('classrooms')->where(fn ($q) => $q->where('school_id', app(TenantContext::class)->id())->where('academic_year_id', $this->input('academic_year_id'))->where('level', $this->input('level'))->where('grade', $this->input('grade')))->ignore($classroom)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'tutor' => ['nullable', 'string', 'max:150'],
            'courses' => ['nullable', 'array'],
            'courses.*' => ['integer', 'distinct', SchoolRule::exists('courses')],
        ];
    }
}
