<?php

namespace Database\Seeders;

use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Los datos de demostración solo se permiten en local o testing.');
        }
        $admin = User::firstOrCreate(['email' => 'admin@aula.local'], ['name' => 'Administrador', 'password' => 'Aula2026!Demo', 'role' => 'admin']);
        $current = now()->year;
        $year = AcademicYear::firstOrCreate(['name' => (string) $current], ['starts_on' => "$current-03-09", 'ends_on' => "$current-12-18", 'is_open' => true]);
        // Este seeder corre sin eventos de modelo, así que los bimestres se crean aquí.
        if ($year->terms()->doesntExist()) {
            $year->createDefaultTerms();
        }
        // Hoy, recortado al año escolar: el seeder debe funcionar también en vacaciones.
        $enrolledOn = min(max(now()->toDateString(), $year->starts_on->toDateString()), $year->ends_on->toDateString());
        $courses = collect(['Matemática', 'Comunicación', 'Ciencia y Tecnología', 'Personal Social', 'Educación Física', 'Arte y Cultura', 'Inglés'])->map(fn ($name) => Course::firstOrCreate(['name' => $name]));
        $rooms = collect();
        foreach ([1, 2, 3, 4, 5, 6] as $grade) {
            $room = Classroom::firstOrCreate(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => $grade, 'section' => 'A'], ['capacity' => 30, 'tutor' => 'Docente de demostración']);
            $room->courses()->syncWithoutDetaching($courses->pluck('id'));
            $rooms->push($room);
        }
        $names = [['Lucía', 'Flores Rojas'], ['Mateo', 'García Torres'], ['Valentina', 'Mendoza Ruiz'], ['Santiago', 'Quispe Vega'], ['Camila', 'Ramos Díaz'], ['Sebastián', 'Vargas León'], ['Sofía', 'Castro Pérez'], ['Diego', 'Salazar Luna']];
        foreach ($names as $index => [$first, $last]) {
            $student = Student::firstOrCreate(['document' => 'DEMO'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)], ['first_name' => $first, 'last_name' => $last, 'birth_date' => '2016-05-12', 'guardian_name' => 'Apoderado de '.$first, 'guardian_phone' => '000000000', 'active' => true, 'address' => 'Datos ficticios de demostración']);
            if ($index < 6 && ! $student->enrollments()->where('academic_year_id', $year->id)->exists()) {
                (new EnrollStudentAction(new Enrollment))->execute(EnrollStudentDto::fromArray(['student_id' => $student->id, 'classroom_id' => $rooms[$index]->id, 'enrolled_on' => $enrolledOn, 'notes' => 'Registro ficticio de demostración.'], $admin->id));
            }
        }
        $this->call(ExpansionSeeder::class);
    }
}
