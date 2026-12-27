<?php

namespace App\Http\Requests\API\v1\User;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class LinkGuardianStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'distinct', SchoolRule::exists('students')],
        ];
    }
}
