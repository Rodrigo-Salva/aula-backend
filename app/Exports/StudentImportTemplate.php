<?php

namespace App\Exports;

use App\Services\StudentCsvParser;
use App\Support\Csv;

/** Plantilla CSV descargable para la importación de alumnos. */
class StudentImportTemplate
{
    public function write($out): void
    {
        Csv::header($out, StudentCsvParser::HEADERS);
        Csv::header($out, ['12345678', 'Ana', 'Pérez Ramos', '2015-03-10', 'María Ramos', '999888777', 'familia@ejemplo.pe', 'Av. Ejemplo 123']);
    }
}
