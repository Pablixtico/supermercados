<?php

namespace Supermercados\Exceptions;

class UnknownSupermarket extends SupermercadosException
{
    public function __construct(string $key)
    {
        parent::__construct("No hay ningún supermercado registrado con la clave «{$key}».");
    }
}
