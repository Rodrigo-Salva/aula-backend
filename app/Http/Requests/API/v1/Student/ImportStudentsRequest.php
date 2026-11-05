<?php

namespace App\Http\Requests\API\v1\Student;

use Illuminate\Foundation\Http\FormRequest;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']];
    }
}
