<?php

namespace Supermercados\Testing;

use Supermercados\Contracts\SupermarketDriver;
use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\ProductNotFound;

/**
 * Un supermercado de mentira para los tests de quien consume el paquete:
 * se le dan los productos hechos y busca por nombre, sin red ni sorpresas.
 */
final class FakeDriver implements SupermarketDriver
{
    /** @param list<Product> $products */
    public function __construct(
        private readonly array $products = [],
        private readonly string $key = 'fake',
        private readonly string $name = 'Súper de pruebas',
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function available(): bool
    {
        return true;
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        $encontrados = array_values(array_filter(
            $this->products,
            fn (Product $producto) => $query === '' || stripos($producto->name, $query) !== false,
        ));

        return new SearchResult($this->key, $query, array_slice($encontrados, 0, $limit), count($encontrados));
    }

    public function product(string $id): Product
    {
        foreach ($this->products as $producto) {
            if ($producto->id === $id) {
                return $producto;
            }
        }

        throw new ProductNotFound($this->key, $id);
    }
}
