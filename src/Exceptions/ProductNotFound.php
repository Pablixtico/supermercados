<?php

namespace Supermercados\Exceptions;

class ProductNotFound extends SupermercadosException
{
    public function __construct(public readonly string $supermarket, public readonly string $productId)
    {
        parent::__construct("[{$supermarket}] No existe ningún producto con id «{$productId}».");
    }
}
