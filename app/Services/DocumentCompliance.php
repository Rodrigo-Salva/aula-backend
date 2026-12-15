<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Support\Collection;

class DocumentCompliance
{
    public function requiredKinds(Enrollment $enrollment): Collection
    {
        return $enrollment->academicYear->documentRequirements()
            ->where('level', $enrollment->classroom->level)->pluck('kind')->unique()->values();
    }

    public function missingKinds(Enrollment $enrollment): Collection
    {
        $required = $this->requiredKinds($enrollment);
        $approved = $enrollment->student->documents()->where('status', 'approved')->pluck('kind')->unique();

        return $required->diff($approved)->values();
    }

    public function apply(Enrollment $enrollment): Enrollment
    {
        $enrollment->loadMissing(['student', 'academicYear', 'classroom']);
        $missing = $this->missingKinds($enrollment);
        $status = $missing->isEmpty() ? 'complete' : 'provisional';
        $settings = SchoolSetting::query()->first();
        $days = max(1, (int) ($settings?->provisional_days ?? 30));
        $enrollment->update([
            'admission_status' => $status,
            'provisional_until' => $status === 'provisional'
                ? ($enrollment->enrolled_on ?? today())->copy()->addDays($days)
                : null,
        ]);

        return $enrollment->refresh();
    }

    public function syncStudent(Student $student): void
    {
        $student->enrollments()->with(['student', 'academicYear', 'classroom'])->get()->each(fn (Enrollment $enrollment) => $this->apply($enrollment));
    }
}
