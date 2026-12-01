<?php

namespace Supermercados\DTO;

/**
 * Una búsqueda lanzada a varios supermercados a la vez.
 *
 * Que un súper falle no puede tirar la búsqueda entera: sus errores se recogen
 * aparte y los demás resultados llegan igual.
 */
final readonly class MultiSearchResult
{
    /**
     * @param  array<string, SearchResult>  $results  Por clave de supermercado.
     * @param  array<string, string>  $errors  Supermercados que fallaron y por qué.
     */
    public function __construct(
        public array $results,
        public array $errors = [],
    ) {}

    /** Todos los productos de todos los súpers, en una sola lista. @return list<Product> */
    public function products(): array
    {
        $todos = [];

        foreach ($this->results as $resultado) {
            foreach ($resultado->products as $producto) {
                $todos[] = $producto;
            }
        }

        return $todos;
    }
}
