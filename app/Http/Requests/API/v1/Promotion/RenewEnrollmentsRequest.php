<?php

namespace App\Http\Requests\API\v1\Promotion;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class RenewEnrollmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'target_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'enrolled_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
