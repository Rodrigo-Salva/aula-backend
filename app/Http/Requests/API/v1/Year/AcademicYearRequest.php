<?php

namespace App\Http\Requests\API\v1\Year;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'digits:4', Rule::unique('academic_years')->ignore($this->route('year'))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_open' => ['required', 'boolean'],
        ];
    }
}
