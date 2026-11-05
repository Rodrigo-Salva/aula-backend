<?php

namespace App\Http\Requests\API\v1\Document;

use App\Models\StudentDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDocumentRequest extends FormRequest
{
    /** El personal sube para cualquier alumno; un apoderado, solo para los suyos (StudentPolicy::view). */
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('student'));
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(array_keys(StudentDocument::KINDS))],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
