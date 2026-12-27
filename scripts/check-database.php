<?php

use App\Actions\v1\Enrollment\ChangeEnrollmentStatusAction;
use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\ChangeEnrollmentStatusDto;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Integration check on the configured local PostgreSQL database. All changes roll back.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || config('database.default') !== 'pgsql') {
    fwrite(STDERR, "Esta comprobación requiere PostgreSQL y APP_ENV=local.\n");
    exit(1);
}

DB::beginTransaction();
try {
    $user = User::where('role', 'admin')->firstOrFail();
    $year = AcademicYear::create(['name' => 'QA-'.bin2hex(random_bytes(5)), 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(), 'is_open' => true]);
    $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'QA', 'capacity' => 1]);
    $student = Student::create(['document' => 'QA'.bin2hex(random_bytes(5)), 'first_name' => 'Prueba', 'last_name' => 'Temporal', 'birth_date' => '2016-01-01', 'guardian_name' => 'Prueba', 'guardian_phone' => '000000000', 'active' => true]);
    $data = ['student_id' => $student->id, 'classroom_id' => $room->id];
    $enroll = new EnrollStudentAction(new Enrollment);
    $enroll->execute(EnrollStudentDto::fromArray($data, $user->id));
    $enrollment = $enroll->getElement();
    try {
        (new EnrollStudentAction(new Enrollment))->execute(EnrollStudentDto::fromArray($data, $user->id));
        throw new RuntimeException('Se permitió un duplicado.');
    } catch (ValidationException $expected) {
    }
    (new ChangeEnrollmentStatusAction($enrollment))->execute(new ChangeEnrollmentStatusDto('cancelled', 'Comprobación temporal'));
    (new ChangeEnrollmentStatusAction($enrollment))->execute(new ChangeEnrollmentStatusDto('active'));
    if ($enrollment->fresh()->status !== 'active') {
        throw new RuntimeException('Falló la reactivación.');
    }
    echo "PostgreSQL: registro, rechazo de duplicado, anulación y reactivación correctos. Cambios revertidos.\n";
} finally {
    DB::rollBack();
}
