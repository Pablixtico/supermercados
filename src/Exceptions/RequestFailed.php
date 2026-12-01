<?php

namespace Supermercados\Exceptions;

use Throwable;

/** El supermercado no respondió, o respondió algo que no se entiende. */
class RequestFailed extends SupermercadosException
{
    public function __construct(
        public readonly string $supermarket,
        string $message,
        public readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct("[{$supermarket}] {$message}", 0, $previous);
    }
}
