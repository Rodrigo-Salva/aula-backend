<?php

namespace App\Http\Requests\API\v1\Lesson;

use App\Support\Tenancy\SchoolRule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', 'integer', SchoolRule::exists('classrooms')],
            'course_id' => ['required', 'integer', SchoolRule::exists('courses')],
            'teacher_id' => ['required', 'integer', SchoolRule::exists('teachers')],
            'weekday' => ['required', 'integer', 'between:1,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ];
    }
}
