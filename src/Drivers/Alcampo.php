<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Support\Money;

/**
 * Alcampo, vía la API de compraonline.alcampo.es (forma comprobada en vivo el
 * 2026-12-01).
 *
 * La ruta de búsqueda está detrás de AWS WAF con desafío de navegador: hace falta
 * la cookie `aws-waf-token` que tu propio navegador obtiene al entrar en la
 * tienda. Cópiala a la configuración (`waf_token`); caduca cada cierto tiempo y
 * hay que renovarla a mano. Este paquete no resuelve el desafío por su cuenta.
 *
 * No hay endpoint utilizable de ficha por id: `product()` busca por el id y se
 * queda con la coincidencia exacta, que para el DTO de este paquete trae lo mismo.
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
        $respuesta = $this->getJson($this->base().'/api/webproductpagews/v6/product-pages/search', [
            'q' => $query,
            'maxPageSize' => $limit,
            'maxProductsToDecorate' => $limit,
            'tag' => 'web',
        ]);

        return new SearchResult($this->key(), $query, array_slice($this->flatten($respuesta), 0, $limit));
    }

    public function product(string $id): Product
    {
        $respuesta = $this->getJson($this->base().'/api/webproductpagews/v6/product-pages/search', [
            'q' => $id,
            'maxPageSize' => 10,
            'maxProductsToDecorate' => 10,
            'tag' => 'web',
        ]);

        foreach ($this->flatten($respuesta) as $producto) {
            if ($producto->id === $id) {
                return $producto;
            }
        }

        throw new ProductNotFound($this->key(), $id);
    }

    protected function defaultHeaders(): array
    {
        $cabeceras = parent::defaultHeaders();

        // El CDN rechaza user-agents que no parezcan un navegador corriente, hasta
        // en las rutas públicas sin desafío: se manda uno normal, configurable.
        $cabeceras['User-Agent'] ??= (string) $this->cfg(
            'user_agent',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        );

        if (! isset($cabeceras['Cookie']) && ($token = $this->cfg('waf_token')) !== null && $token !== '') {
            $cabeceras['Cookie'] = 'aws-waf-token='.$token;
        }

        return $cabeceras;
    }

    private function base(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://www.compraonline.alcampo.es'), '/');
    }

    /**
     * Aplana los grupos de la respuesta (resultados, patrocinados...) a productos.
     *
     * @param  array<string, mixed>  $respuesta
     * @return list<Product>
     */
    private function flatten(array $respuesta): array
    {
        $productos = [];

        foreach ($respuesta['productGroups'] ?? [] as $grupo) {
            foreach ($grupo['decoratedProducts'] ?? [] as $datos) {
                $producto = $this->map($datos);

                if ($producto !== null) {
                    $productos[] = $producto;
                }
            }
        }

        return $productos;
    }

    /** @param array<string, mixed> $datos */
    private function map(array $datos): ?Product
    {
        // El id que se enseña y se enlaza es el del minorista ("54178"), no el UUID.
        $id = $datos['retailerProductId'] ?? $datos['productId'] ?? null;
        $importe = $datos['price']['amount'] ?? null;

        if ($id === null || $importe === null) {
            return null;
        }

        $porUnidad = $datos['unitPrice']['price']['amount'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $id,
            name: (string) ($datos['name'] ?? ''),
            brand: isset($datos['brand']) && $datos['brand'] !== '' ? (string) $datos['brand'] : null,
            priceCents: Money::toCents($importe),
            currency: (string) ($datos['price']['currency'] ?? 'EUR'),
            unitPriceCents: $porUnidad !== null ? Money::toCents($porUnidad) : null,
            unitMeasure: $this->measure($datos['unitPrice']['unitName'] ?? null),
            packaging: $datos['packSizeDescription'] ?? null,
            imageUrl: $datos['image']['src'] ?? null,
            categories: array_values(array_filter($datos['categoryPath'] ?? [], 'is_string')),
            available: (bool) ($datos['available'] ?? true),
        );
    }

    private function measure(?string $unitName): ?string
    {
        return match ($unitName) {
            'PER_LITRE' => 'l',
            'PER_KILOGRAM' => 'kg',
            'PER_UNIT' => 'ud',
            default => $unitName,
        };
    }
}
