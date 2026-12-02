<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;
use Supermercados\Geo\MercadonaWarehouses;
use Supermercados\Support\Money;

/**
 * Mercadona, vía la API de su tienda online y su buscador (Algolia).
 *
 * No es una API oficial documentada, pero es la que usa la propia tienda y lleva
 * años estable. Los precios dependen del almacén (`warehouse`): configúralo con el
 * de tu zona (se ve en las peticiones de tienda.mercadona.es al elegir código
 * postal). Las credenciales de Algolia son las públicas que incrusta la web; si
 * algún día rotan, son configuración, no código.
 */
final class Mercadona extends HttpDriver
{
    private const API = 'https://tienda.mercadona.es/api';

    public function key(): string
    {
        return 'mercadona';
    }

    public function name(): string
    {
        return 'Mercadona';
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        $app = (string) $this->cfg('algolia_app_id', '7UZJKL1DJ0');

        $respuesta = $this->postJson(
            sprintf(
                'https://%s-dsn.algolia.net/1/indexes/products_prod_%s_es/query',
                strtolower($app),
                $this->warehouse(),
            ),
            ['query' => $query, 'hitsPerPage' => $limit],
            [
                'X-Algolia-Application-Id' => $app,
                'X-Algolia-API-Key' => (string) $this->cfg('algolia_api_key', '9d8f2e39e90df472b4f2e559a116fe17'),
            ],
        );

        // Un hit sin precio no sirve para nada aguas abajo: fuera.
        $productos = array_values(array_filter(array_map(
            fn (array $hit) => $this->fromHit($hit),
            $respuesta['hits'] ?? [],
        )));

        return new SearchResult($this->key(), $query, $productos, $respuesta['nbHits'] ?? null);
    }

    public function product(string $id): Product
    {
        try {
            $datos = $this->getJson(self::API."/products/{$id}/", [
                'lang' => 'es',
                'wh' => $this->warehouse(),
            ]);
        } catch (RequestFailed $excepcion) {
            throw $excepcion->status === 404 ? new ProductNotFound($this->key(), $id) : $excepcion;
        }

        $producto = $this->fromApi($datos);

        return $producto ?? throw new RequestFailed($this->key(), "La ficha del producto {$id} llegó sin precio.");
    }

    /**
     * El almacén que fija los precios, por este orden:
     *  1. `warehouse` explícito en la configuración (gana siempre).
     *  2. el que corresponde a `postal_code`, si se ha dado una ubicación.
     *  3. el de Valencia por defecto, para que nunca se quede sin precios.
     */
    private function warehouse(): string
    {
        $explicito = $this->cfg('warehouse');

        if ($explicito !== null && $explicito !== '') {
            return (string) $explicito;
        }

        return MercadonaWarehouses::forPostalCode($this->cfg('postal_code') !== null ? (string) $this->cfg('postal_code') : null)
            ?? '4315';
    }

    /** @param array<string, mixed> $hit */
    private function fromHit(array $hit): ?Product
    {
        return $this->map(
            $hit,
            imageUrl: $hit['thumbnail'] ?? null,
            categories: array_values(array_filter(array_map(
                fn ($categoria) => is_array($categoria) ? ($categoria['name'] ?? null) : null,
                $hit['categories'] ?? [],
            ))),
        );
    }

    /** @param array<string, mixed> $datos */
    private function fromApi(array $datos): ?Product
    {
        // La ficha trae las categorías como árbol; se aplana la primera rama.
        $categorias = [];
        $nivel = $datos['categories'][0] ?? null;

        while (is_array($nivel)) {
            $categorias[] = (string) ($nivel['name'] ?? '');
            $nivel = $nivel['categories'][0] ?? null;
        }

        return $this->map(
            $datos,
            imageUrl: $datos['photos'][0]['regular'] ?? null,
            categories: array_values(array_filter($categorias)),
        );
    }

    /**
     * Lo que comparten el hit del buscador y la ficha: mismo mapeo, una sola verdad.
     *
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $categories
     */
    private function map(array $datos, ?string $imageUrl, array $categories): ?Product
    {
        $precios = $datos['price_instructions'] ?? [];
        $precio = $precios['unit_price'] ?? null;

        if ($precio === null || ($datos['id'] ?? null) === null) {
            return null;
        }

        $porReferencia = $precios['bulk_price'] ?? null;

        return new Product(
            supermarket: $this->key(),
            id: (string) $datos['id'],
            name: (string) ($datos['display_name'] ?? ''),
            brand: isset($datos['brand']) && $datos['brand'] !== '' ? (string) $datos['brand'] : null,
            priceCents: Money::toCents($precio),
            unitPriceCents: $porReferencia !== null ? Money::toCents($porReferencia) : null,
            unitMeasure: $precios['reference_format'] ?? null,
            packaging: $datos['packaging'] ?? null,
            imageUrl: $imageUrl,
            shareUrl: $datos['share_url'] ?? null,
            categories: $categories,
            available: ($datos['status'] ?? null) !== 'unavailable',
        );
    }
}
