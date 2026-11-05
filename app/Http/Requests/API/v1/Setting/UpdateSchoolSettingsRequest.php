<?php

namespace App\Http\Requests\API\v1\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'document_policy' => ['nullable', Rule::in(['provisional', 'block'])],
            'provisional_days' => ['nullable', 'integer', 'between:1,180'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }
}
