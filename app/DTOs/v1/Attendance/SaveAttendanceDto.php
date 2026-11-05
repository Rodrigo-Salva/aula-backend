<?php

namespace App\DTOs\v1\Attendance;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final readonly class SaveAttendanceDto
{
    /**
     * @param  array<int, array{status: string, note?: ?string, correction_reason?: ?string}>  $rows  indexadas por id de matrícula
     */
    public function __construct(
        public User $user,
        public int $classroomId,
        public string $date,
        public array $rows,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($request->user(), (int) $data['classroom_id'], $data['on_date'], $data['rows']);
    }
}
