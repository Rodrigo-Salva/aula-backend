<?php

namespace App\Http\Requests\API\v1\Attendance;

use App\Models\Attendance;
use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'on_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'rows' => ['required', 'array', 'max:100'],
            'rows.*.status' => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            'rows.*.note' => ['nullable', 'string', 'max:500'],
            'rows.*.correction_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
