<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StudentImportController extends Controller
{
    private const HEADERS = ['documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'apoderado', 'telefono', 'email', 'direccion'];

    public function create()
    {
        return view('students.import');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::HEADERS, ';', '"', '');
            fputcsv($out, ['12345678', 'Ana', 'Pérez Ramos', '2015-03-10', 'María Ramos', '999888777', 'familia@ejemplo.pe', 'Av. Ejemplo 123'], ';', '"', '');
            fclose($out);
        }, 'plantilla-alumnos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($handle);
        rewind($handle);
        $delimiter = substr_count((string) $first, ';') >= substr_count((string) $first, ',') ? ';' : ',';
        $headers = fgetcsv($handle, 0, $delimiter, '"', '');
        $headers = array_map(fn ($value) => mb_strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $value))), $headers ?: []);
        if ($headers !== self::HEADERS) {
            throw ValidationException::withMessages(['file' => 'Las columnas no coinciden. Descarga y usa la plantilla oficial sin cambiar los encabezados.']);
        }
        $rows = [];
        $documents = [];
        $line = 1;
        $errors = [];
        while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= 1000) {
                $errors[] = 'El archivo supera el máximo de 1000 alumnos.';
                break;
            }
            if (count($values) !== count(self::HEADERS)) {
                $errors[] = "Fila {$line}: cantidad de columnas inválida.";

                continue;
            }
            $row = array_combine(self::HEADERS, array_map(fn ($value) => trim((string) $value), $values));
            $validator = Validator::make($row, [
                'documento' => ['required', 'regex:/^[A-Za-z0-9-]{6,20}$/'], 'nombres' => ['required', 'string', 'max:100'],
                'apellidos' => ['required', 'string', 'max:100'], 'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today'],
                'apoderado' => ['required', 'string', 'max:150'], 'telefono' => ['required', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'], 'direccion' => ['nullable', 'string', 'max:255'],
            ]);
            if ($validator->fails()) {
                $errors[] = "Fila {$line}: ".$validator->errors()->first();

                continue;
            }
            if (isset($documents[mb_strtolower($row['documento'])])) {
                $errors[] = "Fila {$line}: documento repetido en el archivo.";

                continue;
            }
            $documents[mb_strtolower($row['documento'])] = true;
            $rows[] = $row;
        }
        fclose($handle);
        if ($rows && Student::whereIn('document', array_column($rows, 'documento'))->exists()) {
            $errors[] = 'Uno o más documentos ya existen en el sistema.';
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'El archivo no contiene alumnos.']);
        }
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Student::create(['document' => $row['documento'], 'first_name' => $row['nombres'], 'last_name' => $row['apellidos'],
                    'birth_date' => $row['fecha_nacimiento'], 'guardian_name' => $row['apoderado'], 'guardian_phone' => $row['telefono'],
                    'guardian_email' => $row['email'] ?: null, 'address' => $row['direccion'] ?: null, 'active' => true]);
            }
        }, 3);

        return redirect()->route('students.index')->with('success', count($rows).' alumnos importados correctamente.');
    }
}
