<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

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

/**
 * Como clienteFalso, pero guardando cada petición enviada en $historial para
 * poder afirmar sobre cabeceras y URLs.
 *
 * @param  list<Response>  $respuestas
 * @param  list<array{request: RequestInterface, response: Response}>  $historial
 */
function clienteFalsoConHistorial(array $respuestas, array &$historial): Client
{
    $pila = HandlerStack::create(new MockHandler($respuestas));
    $pila->push(Middleware::history($historial));

    return new Client(['handler' => $pila, 'http_errors' => false]);
}
