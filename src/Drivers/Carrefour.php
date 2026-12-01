<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\NotIntegrated;
use Supermercados\Support\Money;

/**
 * Carrefour España, vía Empathy.co, el buscador SaaS que usa su propia web.
 *
 * La web de carrefour.es está detrás de anti-bot, pero su buscador vive fuera, en
 * api.empathy.co, pensado para llamarse desde el navegador sin credenciales: por
 * ahí responde también a peticiones de servidor (forma comprobada en vivo el
 * 2026-12-01). No hay endpoint razonable de ficha por id, así que `product()`
 * sigue siendo un hueco (`NotIntegrated`).
 */
final class Carrefour extends HttpDriver
{
    public function key(): string
    {
        return 'carrefour';
    }

    public function name(): string
    {
        return 'Carrefour';
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        $respuesta = $this->getJson($this->empathy().'/search', [
            'query' => $query,
            'lang' => 'es',
            // FOOD es el supermercado; CELLAR (bodega) y NONFOOD existen también.
            'catalog' => (string) $this->cfg('catalog', 'FOOD'),
            'rows' => $limit,
            'start' => 0,
            'store' => (string) $this->cfg('store', '005290'),
            'scope' => 'desktop',
        ]);

        $catalogo = $respuesta['catalog'] ?? [];

        $productos = array_values(array_filter(array_map(
            fn (array $datos) => $this->map($datos),
            $catalogo['content'] ?? [],
        )));

        return new SearchResult($this->key(), $query, $productos, $catalogo['numFound'] ?? null);
    }

    public function product(string $id): Product
    {
        throw new NotIntegrated($this->key(), 'product');
    }

    private function empathy(): string
    {
        return rtrim((string) $this->cfg('empathy_base', 'https://api.empathy.co/search/v1/query/carrefour'), '/');
    }

    private function site(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://www.carrefour.es'), '/');
    }

    /** @param array<string, mixed> $datos */
    private function map(array $datos): ?Product
    {
        $id = $datos['product_id'] ?? null;
        $precio = $datos['active_price'] ?? $datos['list_price'] ?? null;

        if ($id === null || $precio === null) {
            return null;
        }

        $url = $datos['url_for_play_service'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $id,
            name: (string) ($datos['display_name'] ?? ''),
            brand: isset($datos['brand']) && $datos['brand'] !== '' ? (string) $datos['brand'] : null,
            priceCents: Money::toCents($precio),
            unitMeasure: $datos['measure_unit'] ?? null,
            packaging: $datos['recipient'] ?? null,
            imageUrl: $datos['image_for_play_service'] ?? null,
            shareUrl: $url !== null ? $this->absolute((string) $url) : null,
            available: (bool) ($datos['sale_point_available'] ?? true),
        );
    }

    private function absolute(string $ruta): string
    {
        return str_starts_with($ruta, 'http') ? $ruta : $this->site().$ruta;
    }
}
