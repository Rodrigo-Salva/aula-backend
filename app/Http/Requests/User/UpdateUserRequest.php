<?php

namespace App\Http\Requests\User;

class UpdateUserRequest extends UserRequest
{
    public function rules(): array
    {
        return $this->baseRules() + ['active' => ['required', 'boolean']];
    }
}
