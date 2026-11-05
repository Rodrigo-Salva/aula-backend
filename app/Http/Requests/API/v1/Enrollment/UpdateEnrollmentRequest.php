<?php

namespace App\Http\Requests\API\v1\Enrollment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['active', 'cancelled'])],
            'reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:1000'],
        ];
    }
}
