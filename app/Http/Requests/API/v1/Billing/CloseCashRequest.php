<?php

namespace App\Http\Requests\API\v1\Billing;

use Illuminate\Foundation\Http\FormRequest;

class CloseCashRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'closed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
