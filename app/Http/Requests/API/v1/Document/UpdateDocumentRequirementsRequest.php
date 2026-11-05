<?php

namespace App\Http\Requests\API\v1\Document;

use App\Models\StudentDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentRequirementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'requirements' => ['nullable', 'array'],
            'requirements.*' => ['nullable', 'array'],
            'requirements.*.*' => ['string', Rule::in(array_keys(StudentDocument::KINDS))],
        ];
    }
}
