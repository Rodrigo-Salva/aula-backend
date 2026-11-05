<?php

namespace App\Http\Requests\API\v1\Document;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('staff');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ];
    }
}
