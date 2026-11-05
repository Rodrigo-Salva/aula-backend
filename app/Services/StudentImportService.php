<?php

namespace App\Services;

use App\Models\Student;
use App\Support\Csv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StudentImportService
{
    public const HEADERS = ['documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'apoderado', 'telefono', 'email', 'direccion'];

    public const MAX_ROWS = 1000;

    /** Importa todos los alumnos del archivo o ninguno. Devuelve la cantidad importada. */
    public function import(string $path): int
    {
        $rows = $this->parse($path);
        $this->assertNoExistingDocuments($rows);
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

    public function writeTemplate($out): void
    {
        Csv::header($out, self::HEADERS);
        Csv::header($out, ['12345678', 'Ana', 'Pérez Ramos', '2015-03-10', 'María Ramos', '999888777', 'familia@ejemplo.pe', 'Av. Ejemplo 123']);
    }

    /** @return array<int, array<string, string>> filas válidas con las claves de HEADERS */
    private function parse(string $path): array
    {
        $handle = $this->openUtf8($path);
        $first = (string) fgets($handle);
        rewind($handle);
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $headers = fgetcsv($handle, 0, $delimiter, '"', '');
        $headers = array_map(fn ($value) => mb_strtolower(trim((string) $value)), $headers ?: []);
        if ($headers !== self::HEADERS) {
            throw ValidationException::withMessages(['file' => 'Las columnas no coinciden. Descarga y usa la plantilla oficial sin cambiar los encabezados.']);
        }
        $rows = [];
        $seen = [];
        $errors = [];
        $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = 'El archivo supera el máximo de '.self::MAX_ROWS.' alumnos.';
                break;
            }
            if (count($values) !== count(self::HEADERS)) {
                $errors[] = "Fila {$line}: cantidad de columnas inválida.";

                continue;
            }
            $row = array_combine(self::HEADERS, array_map(fn ($value) => trim((string) $value), $values));
            $error = $this->rowError($row, $seen);
            if ($error) {
                $errors[] = "Fila {$line}: {$error}";

                continue;
            }
            $seen[mb_strtolower($row['documento'])] = true;
            $rows[] = $row;
        }
        fclose($handle);
        if ($errors) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'El archivo no contiene alumnos.']);
        }

        return $rows;
    }

    private function rowError(array $row, array $seen): ?string
    {
        $validator = Validator::make($row, [
            'documento' => ['required', 'regex:/^[A-Za-z0-9-]{6,20}$/'], 'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'], 'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today'],
            'apoderado' => ['required', 'string', 'max:150'], 'telefono' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'], 'direccion' => ['nullable', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        return isset($seen[mb_strtolower($row['documento'])]) ? 'documento repetido en el archivo.' : null;
    }

    private function assertNoExistingDocuments(array $rows): void
    {
        if (Student::whereIn('document', array_column($rows, 'documento'))->exists()) {
            throw ValidationException::withMessages(['file' => 'Uno o más documentos ya existen en el sistema.']);
        }
    }

    /**
     * Abre el archivo como UTF-8 sin BOM. Excel en español guarda CSV en Windows-1252:
     * si el contenido no es UTF-8 válido se convierte para no romper tildes ni la base de datos.
     *
     * @return resource
     */
    private function openUtf8(string $path)
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        return $handle;
    }
}
