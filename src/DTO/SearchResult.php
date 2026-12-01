<?php

namespace Supermercados\DTO;

/** Lo que devuelve una búsqueda en un supermercado concreto. */
final readonly class SearchResult
{
    /** @param list<Product> $products */
    public function __construct(
        public string $supermarket,
        public string $query,
        public array $products,
        /** Total que dice el súper que hay, si lo dice (puede ser mayor que el límite pedido). */
        public ?int $total = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->products === [];
    }
}
