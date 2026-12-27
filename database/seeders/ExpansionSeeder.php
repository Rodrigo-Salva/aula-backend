<?php

namespace Database\Seeders;

use App\Actions\v1\Billing\RegisterPaymentAction;
use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExpansionSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demostración solo disponible en local/testing.');
        }
        DB::transaction(function () {
            if (! SchoolSetting::query()->where('school_id', 1)->exists()) {
                SchoolSetting::create(['name' => 'Mi Colegio', 'accent' => '#25765b']);
            }
            $student = Student::where('document', 'DEMO0001')->first();
            $admin = User::where('email', 'admin@aula.local')->where('role', 'admin')->first();
            if (! $student || ! $admin) {
                return;
            }
            $enrollment = $student->enrollments()->where('status', 'active')->first();
            if (! $enrollment) {
                return;
            }
            $family = User::firstOrCreate(['email' => 'familia@aula.local'], ['name' => 'Familia de demostración', 'password' => 'Familia2026!Demo', 'role' => 'apoderado']);
            if ($family->role === 'apoderado') {
                $family->students()->syncWithoutDetaching([$student->id]);
            }
            $room = $enrollment->classroom;
            $target = Classroom::firstOrCreate(['academic_year_id' => $room->academic_year_id, 'level' => $room->level, 'grade' => $room->grade, 'section' => 'B'], ['capacity' => 30, 'tutor' => 'Docente de demostración']);
            $target->courses()->syncWithoutDetaching($room->courses->pluck('id'));
            $teacher = Teacher::firstOrCreate(['document' => 'DEMOD001'], ['name' => 'Docente de demostración', 'specialty' => 'Educación primaria', 'active' => true]);
            if (! User::where('teacher_id', $teacher->id)->exists()) {
                User::firstOrCreate(['email' => 'docente@aula.local'], ['name' => 'Docente de demostración', 'password' => 'Docente2026!Demo', 'role' => 'docente', 'teacher_id' => $teacher->id]);
            }
            $course = $room->courses->first();
            if ($course) {
                if (! Lesson::where('classroom_id', $room->id)->where('weekday', 1)->exists()) {
                    Lesson::create(['classroom_id' => $room->id, 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '08:45']);
                }
                Grade::firstOrCreate(['enrollment_id' => $enrollment->id, 'course_id' => $course->id, 'term' => 1], ['user_id' => $admin->id, 'mark' => 'A', 'comment' => 'Calificación ficticia de demostración.']);
            }
            $charge = Charge::firstOrCreate(['enrollment_id' => $enrollment->id, 'concept' => 'Pensión de demostración', 'due_on' => now()->year.'-11-10'], ['amount_cents' => 25000]);
            if (! $charge->payments()->exists() && ! $charge->cancelled_at) {
                (new RegisterPaymentAction($charge))->execute(RegisterPaymentDto::fromArray(['amount' => '100.00', 'paid_on' => now()->toDateString(), 'method' => 'Efectivo', 'reference' => 'Ejemplo ficticio', 'request_id' => '3df123c5-3950-4207-9476-314c3d20508c'], $admin->id));
            }
        });
    }
}
