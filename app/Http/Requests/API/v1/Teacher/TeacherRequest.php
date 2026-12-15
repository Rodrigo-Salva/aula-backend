<?php

namespace App\Http\Requests\API\v1\Teacher;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document' => ['required', 'string', 'max:20', Rule::unique('teachers')->where('school_id', app(TenantContext::class)->id())->ignore($this->route('teacher'))],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'active' => ['required', 'boolean'],
        ];
    }
}
