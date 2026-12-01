<?php

namespace Supermercados\Contracts;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\NotIntegrated;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;

/**
 * El contrato que iguala a todos los supermercados.
 *
 * Integrar uno nuevo es implementar esta interfaz y registrarla en el gestor
 * (`Supermercados::register()`); nada del código que consume el paquete debe
 * depender de un supermercado concreto.
 */
interface SupermarketDriver
{
    /** Clave estable y en minúsculas: 'mercadona', 'consum'... Es el id del driver. */
    public function key(): string;

    /** Nombre para enseñar: 'Mercadona'. */
    public function name(): string;

    /**
     * ¿La integración está operativa?
     *
     * Un hueco reservado (un súper aún sin API resuelta) devuelve `false`: existe,
     * aparece en los listados como pendiente, pero el gestor no le lanza búsquedas.
     */
    public function available(): bool;

    /**
     * @throws RequestFailed si el supermercado no responde o responde mal
     * @throws NotIntegrated si este driver todavía no sabe buscar
     */
    public function search(string $query, int $limit = 20): SearchResult;

    /**
     * @throws ProductNotFound si el id no existe en ese supermercado
     * @throws RequestFailed
     * @throws NotIntegrated si este driver todavía no sabe cargar fichas
     */
    public function product(string $id): Product;
}
