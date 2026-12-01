<?php

namespace Supermercados\Exceptions;

/**
 * El driver existe (el hueco está reservado) pero esa operación aún no está
 * integrada: el supermercado no expone una forma razonable de hacerla todavía.
 */
class NotIntegrated extends SupermercadosException
{
    public function __construct(public readonly string $supermarket, string $operation)
    {
        parent::__construct(
            "[{$supermarket}] «{$operation}» todavía no está integrada. El hueco está listo: "
            .'implementa el método en su driver cuando haya un endpoint utilizable.',
        );
    }
}
