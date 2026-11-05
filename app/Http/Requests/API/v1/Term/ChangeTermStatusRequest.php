<?php

namespace App\Http\Requests\API\v1\Term;

use App\Models\AcademicTerm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeTermStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(AcademicTerm::STATUSES))],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
