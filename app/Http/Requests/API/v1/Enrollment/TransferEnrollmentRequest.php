<?php

namespace App\Http\Requests\API\v1\Enrollment;

use Illuminate\Foundation\Http\FormRequest;

class TransferEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
