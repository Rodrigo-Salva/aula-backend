<?php

namespace App\Http\Requests\API\v1\Billing;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateChargesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', SchoolRule::exists('enrollments')],
            'concept' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'string'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'installments' => ['required', 'integer', 'between:1,12'],
        ];
    }
}
