<?php

namespace Supermercados\Geo;

/**
 * De código postal español al almacén de Mercadona de esa zona.
 *
 * El almacén (`warehouse`) decide los precios y el surtido de la tienda online.
 * Mercadona no publica el mapa código postal → almacén, así que este es un mapa
 * por provincia (los dos primeros dígitos del CP) hacia el bloque logístico más
 * cercano de entre los que su buscador expone. Es aproximado a propósito: las
 * diferencias de precio entre almacenes son pequeñas (céntimos), de modo que caer
 * en el almacén vecino no desvía apenas el total, y nunca deja la búsqueda sin
 * precios.
 *
 * Códigos de almacén confirmados en vivo (2026-12-02): mad1, mad2, vlc1, vlc2,
 * bcn1, svq1, alc1. Para afinar una zona concreta, basta fijar `warehouse` a mano
 * en la configuración del driver: gana sobre este mapa.
 */
final class MercadonaWarehouses
{
    /** Almacén al que cae cualquier CP sin provincia reconocida. */
    public const DEFAULT = 'mad1';

    /**
     * Provincia (dos primeros dígitos del CP) → almacén.
     *
     * @var array<string, string>
     */
    private const BY_PROVINCE = [
        // Levante
        '46' => 'vlc1', '12' => 'vlc1',
        // Sureste
        '03' => 'alc1', '30' => 'alc1', '02' => 'alc1',
        // Nordeste (Cataluña, Aragón, Baleares)
        '08' => 'bcn1', '17' => 'bcn1', '25' => 'bcn1', '43' => 'bcn1', '07' => 'bcn1',
        '22' => 'bcn1', '44' => 'bcn1', '50' => 'bcn1',
        // Sur (Andalucía, Extremadura, Canarias, Ceuta y Melilla)
        '41' => 'svq1', '11' => 'svq1', '14' => 'svq1', '21' => 'svq1', '23' => 'svq1',
        '18' => 'svq1', '29' => 'svq1', '04' => 'svq1', '06' => 'svq1', '10' => 'svq1',
        '35' => 'svq1', '38' => 'svq1', '51' => 'svq1', '52' => 'svq1',
        // Centro y norte (Madrid, ambas Castillas, País Vasco, Navarra, La Rioja,
        // Cantabria, Asturias, Galicia) → Madrid, el bloque central.
        '28' => 'mad1', '45' => 'mad1', '19' => 'mad1', '05' => 'mad1', '40' => 'mad1',
        '13' => 'mad1', '16' => 'mad1', '47' => 'mad1', '09' => 'mad1', '34' => 'mad1',
        '49' => 'mad1', '37' => 'mad1', '24' => 'mad1', '42' => 'mad1', '26' => 'mad1',
        '01' => 'mad1', '48' => 'mad1', '20' => 'mad1', '31' => 'mad1', '33' => 'mad1',
        '39' => 'mad1', '15' => 'mad1', '27' => 'mad1', '32' => 'mad1', '36' => 'mad1',
    ];

    /** El almacén de ese CP, o `null` si el CP no es un código postal español válido. */
    public static function forPostalCode(?string $postalCode): ?string
    {
        if ($postalCode === null) {
            return null;
        }

        $cp = preg_replace('/\D/', '', $postalCode);

        if (strlen((string) $cp) !== 5) {
            return null;
        }

        return self::BY_PROVINCE[substr($cp, 0, 2)] ?? self::DEFAULT;
    }
}
