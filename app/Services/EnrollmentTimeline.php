<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Enrollment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EnrollmentTimeline
{
    public function classroomIdOn(Enrollment $enrollment, CarbonInterface|string $date): ?int
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : (string) $date;
        $enrollment->loadMissing(['academicYear', 'transfers']);
        $effectiveStart = max(
            $enrollment->academicYear->starts_on->toDateString(),
            ($enrollment->enrolled_on ?? $enrollment->created_at)->toDateString()
        );
        if ($day < $effectiveStart || $day > $enrollment->academicYear->ends_on->toDateString()) {
            return null;
        }
        if ($enrollment->cancelled_at && $day > $enrollment->cancelled_at->toDateString()) {
            return null;
        }

        $transfers = $enrollment->transfers->sortBy(fn ($item) => ($item->occurred_on?->toDateString() ?? $item->created_at->toDateString()).str_pad((string) $item->id, 12, '0', STR_PAD_LEFT));
        $classroomId = $transfers->first()?->from_classroom_id ?? $enrollment->classroom_id;
        foreach ($transfers as $transfer) {
            $transferDay = $transfer->occurred_on?->toDateString() ?? $transfer->created_at->toDateString();
            if ($transferDay <= $day) {
                $classroomId = $transfer->to_classroom_id;
            }
        }

        return (int) $classroomId;
    }

    public function enrollmentsFor(Classroom $classroom, string $date): Collection
    {
        return Enrollment::with(['student', 'academicYear', 'transfers', 'attendances' => fn ($q) => $q->whereDate('on_date', $date)])
            ->where('academic_year_id', $classroom->academic_year_id)
            ->whereDate('enrolled_on', '<=', $date)
            ->where(fn ($q) => $q->whereNull('cancelled_at')->orWhereDate('cancelled_at', '>=', $date))
            ->get()
            ->filter(fn (Enrollment $enrollment) => $this->classroomIdOn($enrollment, $date) === $classroom->id)
            ->sortBy('student.last_name')
            ->values();
    }
}
