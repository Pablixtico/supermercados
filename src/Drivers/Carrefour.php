<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\NotIntegrated;
use Supermercados\Support\Money;

/**
 * Carrefour España, vía el buscador interno de carrefour.es. **Experimental.**
 *
 * Dos avisos: el endpoint no es público, y la web está detrás de protección
 * anti-bot que puede responder 403 según desde dónde se llame; si pasa, llegará
 * como `RequestFailed` con ese estado (este paquete no esquiva esas protecciones).
 * No hay endpoint razonable de ficha por id, así que `product()` queda como
 * hueco (`NotIntegrated`).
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
        $respuesta = $this->getJson($this->base().'/search-api/query/v1/search', [
            'query' => $query,
            'rows' => $limit,
            'start' => 0,
            'lang' => 'es',
            'scope' => (string) $this->cfg('scope', 'desktop'),
        ]);

        $contenido = $respuesta['content'] ?? [];

        $productos = array_values(array_filter(array_map(
            fn (array $datos) => $this->map($datos),
            $contenido['docs'] ?? [],
        )));

        return new SearchResult($this->key(), $query, $productos, $contenido['numFound'] ?? null);
    }

    public function product(string $id): Product
    {
        throw new NotIntegrated($this->key(), 'product');
    }

    private function base(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://www.carrefour.es'), '/');
    }

    /** @param array<string, mixed> $datos */
    private function map(array $datos): ?Product
    {
        $id = $datos['product_id'] ?? $datos['id'] ?? null;
        $precio = $datos['active_price'] ?? $datos['price'] ?? null;

        if ($id === null || $precio === null) {
            return null;
        }

        $imagen = $datos['image_path'] ?? null;
        $url = $datos['url'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $id,
            name: (string) ($datos['display_name'] ?? ''),
            brand: isset($datos['brand']) && $datos['brand'] !== '' ? (string) $datos['brand'] : null,
            priceCents: Money::toCents($precio),
            imageUrl: $imagen !== null ? $this->absolute((string) $imagen) : null,
            shareUrl: $url !== null ? $this->absolute((string) $url) : null,
        );
    }

    private function absolute(string $ruta): string
    {
        return str_starts_with($ruta, 'http') ? $ruta : $this->base().$ruta;
    }
}
