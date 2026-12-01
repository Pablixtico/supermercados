<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Un cliente Guzzle con las respuestas enlatadas: los tests no tocan la red jamás.
 *
 * @param  list<Response>  $respuestas
 */
function clienteFalso(array $respuestas): Client
{
    return new Client(['handler' => HandlerStack::create(new MockHandler($respuestas)), 'http_errors' => false]);
}

/** Una respuesta 200 con cuerpo JSON. */
function json(array $cuerpo, int $estado = 200): Response
{
    return new Response($estado, ['Content-Type' => 'application/json'], json_encode($cuerpo));
}
