<?php

namespace App\Http\Requests\API\v1\Enrollment;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class TransferEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
