<?php

declare(strict_types=1);

namespace App\Actions\v1\Student;

use App\DTOs\v1\Student\ImportStudentsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Models\Student;
use App\Services\StudentCsvParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Importa todos los alumnos del archivo o ninguno. */
class ImportStudentsAction
{
    protected $element;

    protected $parser;

    protected $imported = 0;

    public function __construct(Student $element, ?StudentCsvParser $parser = null)
    {
        $this->element = $element;
        $this->parser = $parser ?? app(StudentCsvParser::class);
    }

    public function execute(ImportStudentsDto $dto): JsonResponse
    {
        return $this
            ->importStudents($dto)
            ->buildResponse();
    }

    protected function importStudents(ImportStudentsDto $dto): self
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
        $this->imported = count($rows);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(['imported' => $this->imported])
            ->withStatusCode(200)
            ->withMessage(trans('custom.message.import.success', ['count' => $this->imported]))
            ->build();
    }
}
