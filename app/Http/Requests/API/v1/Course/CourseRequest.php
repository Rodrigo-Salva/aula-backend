<?php

namespace App\Http\Requests\API\v1\Course;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('courses')->where('school_id', app(TenantContext::class)->id())->ignore($this->route('course'))],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
