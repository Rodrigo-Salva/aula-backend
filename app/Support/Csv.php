<?php

namespace App\Support;

/**
 * Utilidades para exportar CSV compatibles con Excel y seguros ante inyección de fórmulas.
 */
class Csv
{
    public const DELIMITER = ';';

    /** Prefija con apóstrofo las celdas que una hoja de cálculo interpretaría como fórmula. */
    public static function safe(mixed $value): mixed
    {
        return preg_match('/^[\s]*[=+@-]/u', (string) $value) ? "'".$value : $value;
    }

    /** Escribe una fila sanitizada. */
    public static function row($handle, array $row): void
    {
        fputcsv($handle, array_map([self::class, 'safe'], $row), self::DELIMITER, '"', '');
    }

    /** Escribe una fila de encabezados (sin sanitizar). */
    public static function header($handle, array $headers): void
    {
        fputcsv($handle, $headers, self::DELIMITER, '"', '');
    }

    /** Abre la salida del navegador con BOM UTF-8 para que Excel reconozca los acentos. */
    public static function open()
    {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        return $out;
    }
}
