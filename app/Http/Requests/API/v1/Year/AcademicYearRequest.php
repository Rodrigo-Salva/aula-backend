<?php

namespace App\Http\Requests\API\v1\Year;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'digits:4', Rule::unique('academic_years')->where('school_id', app(TenantContext::class)->id())->ignore($this->route('year'))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_open' => ['required', 'boolean'],
        ];
    }
}
