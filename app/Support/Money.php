<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class Money
{
    /** Convierte "123.45" a centavos exactos, sin pasar por flotantes. */
    public static function toCents(string $amount): int
    {
        if (! preg_match('/^\d{1,6}(\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages(['amount' => 'Ingresa un importe válido con hasta dos decimales.']);
        }
        [$whole, $decimal] = array_pad(explode('.', $amount), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($decimal, 2, '0');
        if ($cents < 1) {
            throw ValidationException::withMessages(['amount' => 'El importe debe ser mayor a cero.']);
        }

        return $cents;
    }
}
