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

        // La respuesta real viene envuelta en `catalog` (comprobado el 2026-12-01).
        $catalogo = $respuesta['catalog'] ?? $respuesta;

        $productos = array_values(array_filter(array_map(
            fn (array $datos) => $this->map($datos),
            $catalogo['products'] ?? [],
        )));

        return new SearchResult($this->key(), $query, $productos, $catalogo['totalCount'] ?? null);
    }

    public function product(string $id): Product
    {
        try {
            $datos = $this->getJson($this->base()."/catalog/product/{$id}");
        } catch (RequestFailed $excepcion) {
            throw $excepcion->status === 404 ? new ProductNotFound($this->key(), $id) : $excepcion;
        }

        return $this->map($datos['product'] ?? $datos)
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
        $precios = $datos['priceData'] ?? [];
        $valor = $precios['prices'][0]['value'] ?? null;

        if (($datos['id'] ?? null) === null || ! is_array($valor) || ! isset($valor['centAmount'])) {
            return null;
        }

        // Ojo con el nombre: `centAmount` llega en EUROS con decimales (0.96),
        // no en céntimos, por mucho que se llame así (comprobado el 2026-12-01).
        $porUnidad = $valor['centUnitAmount'] ?? null;
        $marca = $ficha['brand']['name'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $datos['id'],
            name: (string) ($ficha['name'] ?? ''),
            brand: $marca !== null && $marca !== '' ? (string) $marca : null,
            priceCents: Money::toCents($valor['centAmount']),
            currency: (string) ($valor['currencyCode'] ?? 'EUR'),
            unitPriceCents: $porUnidad !== null ? Money::toCents($porUnidad) : null,
            unitMeasure: isset($precios['unitPriceUnitType']) && $precios['unitPriceUnitType'] !== ''
                ? (string) $precios['unitPriceUnitType']
                : null,
            packaging: $ficha['description'] ?? null,
            imageUrl: $ficha['imageURL'] ?? null,
            shareUrl: $ficha['url'] ?? null,
            available: ! (bool) ($datos['outOfStock'] ?? false),
        );
    }
}
