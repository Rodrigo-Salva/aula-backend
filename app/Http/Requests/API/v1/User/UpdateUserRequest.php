<?php

namespace App\Http\Requests\API\v1\User;

class UpdateUserRequest extends UserRequest
{
    public function rules(): array
    {
        return $this->baseRules() + ['active' => ['required', 'boolean']];
    }
}
