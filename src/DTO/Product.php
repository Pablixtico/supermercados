<?php

namespace Supermercados\DTO;

/**
 * Un producto tal y como lo entiende este paquete, venga del súper que venga.
 *
 * El dinero va en céntimos (`int`), nunca en float: es la misma regla que en los
 * proyectos que lo consumen, y los errores de redondeo no entran por aquí.
 */
final readonly class Product
{
    /** @param list<string> $categories Ruta de categorías, de general a concreta. */
    public function __construct(
        /** Clave del driver que lo encontró: 'mercadona', 'consum'... */
        public string $supermarket,
        /** Id del producto en ese supermercado (cada súper tiene los suyos). */
        public string $id,
        public string $name,
        public ?string $brand,
        public int $priceCents,
        public string $currency = 'EUR',
        /** Precio por unidad de medida (el "2,38 €/kg" de la etiqueta), si se conoce. */
        public ?int $unitPriceCents = null,
        /** La unidad de ese precio de referencia: 'kg', 'l', 'ud'... */
        public ?string $unitMeasure = null,
        /** Formato del envase tal y como lo describe el súper: 'Botella 1 L'. */
        public ?string $packaging = null,
        public ?string $imageUrl = null,
        /** Enlace a la ficha en la tienda online, si el súper lo da. */
        public ?string $shareUrl = null,
        public array $categories = [],
        public bool $available = true,
    ) {}
}
