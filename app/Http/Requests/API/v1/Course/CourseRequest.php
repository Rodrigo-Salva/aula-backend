<?php

namespace App\Http\Requests\API\v1\Course;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('courses')->ignore($this->route('course'))],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
