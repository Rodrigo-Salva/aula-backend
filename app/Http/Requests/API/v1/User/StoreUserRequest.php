<?php

namespace App\Http\Requests\API\v1\User;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends UserRequest
{
    public function rules(): array
    {
        return $this->baseRules() + [
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'student_ids' => ['required_if:role,apoderado', 'nullable', 'array'],
            'student_ids.*' => ['integer', 'distinct', SchoolRule::exists('students')],
        ];
    }
}
