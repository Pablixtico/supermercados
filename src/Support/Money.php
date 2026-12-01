<?php

namespace Supermercados\Support;

use InvalidArgumentException;

/**
 * Conversión de los importes que devuelven las APIs a céntimos.
 *
 * Cada súper manda el precio a su manera ("1.55", "1,55", 1.55, céntimos ya
 * hechos...); aquí se normaliza una vez y el resto del paquete solo ve enteros.
 */
final class Money
{
    /** "1,55" | "1.5" | 2 → céntimos. El resultado es siempre un entero. */
    public static function toCents(string|int|float $amount): int
    {
        if (is_int($amount)) {
            return $amount * 100;
        }

        // Un float se congela a dos decimales antes de tocarlo: a partir de aquí
        // todo es aritmética de cadenas, sin redondeos binarios.
        $texto = is_float($amount) ? number_format($amount, 2, '.', '') : trim($amount);
        $texto = str_replace([' ', "\u{A0}", '€'], '', $texto);
        $texto = str_replace(',', '.', $texto);

        if ($texto === '' || preg_match('/^-?\d+(\.\d+)?$/', $texto) !== 1) {
            throw new InvalidArgumentException("Importe no reconocible: «{$amount}».");
        }

        $negativo = str_starts_with($texto, '-');
        [$enteros, $decimales] = array_pad(explode('.', ltrim($texto, '-'), 2), 2, '');

        // Dos decimales, redondeando con el tercero si viene más fino.
        $decimales = str_pad($decimales, 3, '0');
        $centimos = ((int) $enteros) * 100 + (int) substr($decimales, 0, 2);

        if ((int) $decimales[2] >= 5) {
            $centimos++;
        }

        return $negativo ? -$centimos : $centimos;
    }
}
