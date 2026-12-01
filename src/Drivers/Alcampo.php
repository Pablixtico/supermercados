<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;
use Supermercados\Support\Money;

/**
 * Alcampo, vía la API de compraonline.alcampo.es (plataforma Ocado). **Experimental.**
 *
 * Endpoints internos de su tienda online, sin contrato público: el mapeo es
 * defensivo y la URL base es configurable.
 */
final class Alcampo extends HttpDriver
{
    public function key(): string
    {
        return 'alcampo';
    }

    public function name(): string
    {
        return 'Alcampo';
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        $respuesta = $this->getJson($this->base().'/api/v5/products/search', [
            'term' => $query,
            'limit' => $limit,
            'offset' => 0,
        ]);

        $productos = array_values(array_filter(array_map(
            fn ($datos) => is_array($datos) ? $this->map($datos) : null,
            array_values($respuesta['entities']['product'] ?? []),
        )));

        return new SearchResult($this->key(), $query, array_slice($productos, 0, $limit));
    }

    public function product(string $id): Product
    {
        try {
            $respuesta = $this->getJson($this->base()."/api/v5/products/{$id}");
        } catch (RequestFailed $excepcion) {
            throw $excepcion->status === 404 ? new ProductNotFound($this->key(), $id) : $excepcion;
        }

        // La ficha llega envuelta: a veces como entidad suelta, a veces en el mismo
        // mapa de entidades que la búsqueda.
        $datos = $respuesta['product'] ?? $respuesta['entities']['product'][$id] ?? $respuesta;

        return $this->map($datos)
            ?? throw new RequestFailed($this->key(), "La ficha del producto {$id} llegó sin precio.");
    }

    private function base(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://www.compraonline.alcampo.es'), '/');
    }

    /** @param array<string, mixed> $datos */
    private function map(array $datos): ?Product
    {
        $id = $datos['productId'] ?? $datos['id'] ?? null;
        $importe = $datos['price']['current']['amount'] ?? null;

        if ($id === null || $importe === null) {
            return null;
        }

        $porUnidad = $datos['price']['unit']['current']['amount'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $id,
            name: (string) ($datos['name'] ?? ''),
            brand: isset($datos['brand']) && $datos['brand'] !== '' ? (string) $datos['brand'] : null,
            priceCents: Money::toCents($importe),
            currency: (string) ($datos['price']['current']['currency'] ?? 'EUR'),
            unitPriceCents: $porUnidad !== null ? Money::toCents($porUnidad) : null,
            unitMeasure: $datos['price']['unit']['label'] ?? null,
            imageUrl: $datos['image']['src'] ?? ($datos['images'][0]['src'] ?? null),
            available: (bool) ($datos['available'] ?? true),
        );
    }
}
