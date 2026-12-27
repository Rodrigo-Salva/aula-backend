<?php

namespace App\Http\Requests\API\v1\Enrollment;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', SchoolRule::exists('students')],
            'classroom_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'enrolled_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
