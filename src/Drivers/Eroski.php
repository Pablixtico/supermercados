<?php

namespace Supermercados\Drivers;

use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\NotIntegrated;

/**
 * Eroski: hueco reservado.
 *
 * Su tienda online no expone hoy una API JSON utilizable (habría que raspar HTML,
 * y eso se rompe con cada rediseño). El driver existe para que la clave, el nombre
 * y el sitio en la configuración ya estén ocupados: integrar el día que haya
 * endpoint es rellenar estos dos métodos.
 */
final class Eroski extends HttpDriver
{
    public function key(): string
    {
        return 'eroski';
    }

    public function name(): string
    {
        return 'Eroski';
    }

    public function available(): bool
    {
        return false;
    }

    public function search(string $query, int $limit = 20): SearchResult
    {
        throw new NotIntegrated($this->key(), 'search');
    }

    public function product(string $id): Product
    {
        throw new NotIntegrated($this->key(), 'product');
    }
}
