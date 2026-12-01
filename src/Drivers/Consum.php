<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;
use Supermercados\Support\Money;

/**
 * Consum, vía la API REST de tienda.consum.es. **Experimental.**
 *
 * Son los endpoints internos de su tienda online (plataforma tipo commercetools:
 * los importes llegan ya en céntimos, `centAmount`). No hay contrato público, así
 * que el mapeo es defensivo y la URL base es configurable por si cambia.
 */
final class Consum extends HttpDriver
{
    public function key(): string
    {
        return 'consum';
    }

    public function name(): string
    {
        return 'Consum';
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        $respuesta = $this->getJson($this->base().'/catalog/searcher/products', [
            'q' => $query,
            'limit' => $limit,
            'page' => 1,
            'showRecommendations' => 'false',
        ]);

        $productos = array_values(array_filter(array_map(
            fn (array $datos) => $this->map($datos),
            $respuesta['products'] ?? [],
        )));

        return new SearchResult($this->key(), $query, $productos, $respuesta['totalCount'] ?? null);
    }

    public function product(string $id): Product
    {
        try {
            $datos = $this->getJson($this->base()."/catalog/product/{$id}");
        } catch (RequestFailed $excepcion) {
            throw $excepcion->status === 404 ? new ProductNotFound($this->key(), $id) : $excepcion;
        }

        return $this->map($datos)
            ?? throw new RequestFailed($this->key(), "La ficha del producto {$id} llegó sin precio.");
    }

    private function base(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://tienda.consum.es/api/rest/V1.0'), '/');
    }

    /** @param array<string, mixed> $datos */
    private function map(array $datos): ?Product
    {
        $ficha = $datos['productData'] ?? $datos;
        $valor = $datos['priceData']['prices'][0]['value'] ?? null;

        if (($datos['id'] ?? null) === null || ! is_array($valor)) {
            return null;
        }

        // commercetools: el importe ya viene en céntimos.
        $centimos = isset($valor['centAmount'])
            ? (int) $valor['centAmount']
            : (isset($valor['amount']) ? Money::toCents($valor['amount']) : null);

        if ($centimos === null) {
            return null;
        }

        $marca = $ficha['brand']['name'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $datos['id'],
            name: (string) ($ficha['name'] ?? ''),
            brand: $marca !== null && $marca !== '' ? (string) $marca : null,
            priceCents: $centimos,
            currency: (string) ($valor['currencyCode'] ?? 'EUR'),
            packaging: $ficha['description'] ?? null,
            imageUrl: $ficha['imageURL'] ?? null,
            shareUrl: $ficha['url'] ?? null,
            available: ! (bool) ($datos['outOfStock'] ?? false),
        );
    }
}
