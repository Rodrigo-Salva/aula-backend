<?php

namespace App\Http\Requests\API\v1\Grade;

use App\Models\Grade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('academic');
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'term' => ['required', 'integer', 'between:1,4'],
            'rows' => ['required', 'array', 'max:100'],
            'rows.*.mark' => ['nullable', Rule::in(array_keys(Grade::MARKS))],
            'rows.*.comment' => ['nullable', 'string', 'max:500'],
        ];
    }
}
