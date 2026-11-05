<?php

namespace App\Actions\v1\Student;

use App\DTOs\v1\Student\ImportStudentsDto;
use App\Models\Student;
use App\Services\StudentCsvParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Importa todos los alumnos del archivo o ninguno. Devuelve la cantidad importada. */
class ImportStudentsAction
{
    public function __construct(private StudentCsvParser $parser) {}

    public function execute(ImportStudentsDto $dto): int
    {
        $rows = $this->parser->parse($dto->path);
        if (Student::whereIn('document', array_column($rows, 'documento'))->exists()) {
            throw ValidationException::withMessages(['file' => 'Uno o más documentos ya existen en el sistema.']);
        }
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Student::create([
                    'document' => $row['documento'], 'first_name' => $row['nombres'], 'last_name' => $row['apellidos'],
                    'birth_date' => $row['fecha_nacimiento'], 'guardian_name' => $row['apoderado'], 'guardian_phone' => $row['telefono'],
                    'guardian_email' => $row['email'] ?: null, 'address' => $row['direccion'] ?: null, 'active' => true,
                ]);
            }
        }, 3);

        return count($rows);
    }
}
