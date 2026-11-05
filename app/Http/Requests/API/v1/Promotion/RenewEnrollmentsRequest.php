<?php

namespace App\Http\Requests\API\v1\Promotion;

use Illuminate\Foundation\Http\FormRequest;

class RenewEnrollmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'source_id' => ['required', 'integer', 'exists:classrooms,id'],
            'target_id' => ['required', 'integer', 'exists:classrooms,id'],
            'enrolled_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
