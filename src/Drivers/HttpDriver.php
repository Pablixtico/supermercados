<?php

namespace Supermercados\Drivers;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use Supermercados\Contracts\SupermarketDriver;
use Supermercados\Exceptions\RequestFailed;

/**
 * Lo común a todos los drivers que hablan HTTP: el cliente, los errores y el JSON.
 *
 * El cliente se puede inyectar (los tests pasan uno con respuestas enlatadas y no
 * tocan la red jamás); si no, se crea uno con tiempos de espera razonables.
 */
abstract class HttpDriver implements SupermarketDriver
{
    protected readonly ClientInterface $http;

    /** @param array<string, mixed> $config Configuración propia de cada súper (almacén, claves...). */
    public function __construct(
        protected readonly array $config = [],
        ?ClientInterface $http = null,
    ) {
        $this->http = $http ?? new Client([
            'timeout' => 10,
            'connect_timeout' => 5,
            // Los errores HTTP no son excepciones de Guzzle: se miran aquí y se
            // traducen a las excepciones del paquete, con su supermercado delante.
            'http_errors' => false,
            'headers' => [
                'Accept' => 'application/json',
                'Accept-Language' => 'es-ES,es;q=0.9',
                'User-Agent' => 'supermercados-php/1.0',
            ],
        ]);
    }

    public function available(): bool
    {
        return true;
    }

    protected function cfg(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * GET que espera JSON. Devuelve el cuerpo decodificado.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     *
     * @throws RequestFailed
     */
    protected function getJson(string $url, array $query = []): array
    {
        return $this->decode($this->send('GET', $url, ['query' => $query]));
    }

    /**
     * POST con cuerpo JSON que espera JSON.
     *
     * @param  array<string, mixed>  $json
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     *
     * @throws RequestFailed
     */
    protected function postJson(string $url, array $json, array $headers = []): array
    {
        return $this->decode($this->send('POST', $url, ['json' => $json, 'headers' => $headers]));
    }

    /** @param array<string, mixed> $options */
    protected function send(string $method, string $url, array $options): ResponseInterface
    {
        try {
            $respuesta = $this->http->request($method, $url, $options);
        } catch (GuzzleException $excepcion) {
            throw new RequestFailed($this->key(), "No se pudo conectar: {$excepcion->getMessage()}", previous: $excepcion);
        }

        $estado = $respuesta->getStatusCode();

        if ($estado >= 400) {
            throw new RequestFailed($this->key(), "El servidor respondió {$estado}.", $estado);
        }

        return $respuesta;
    }

    /** @return array<string, mixed> */
    protected function decode(ResponseInterface $respuesta): array
    {
        $datos = json_decode((string) $respuesta->getBody(), associative: true);

        if (! is_array($datos)) {
            throw new RequestFailed($this->key(), 'La respuesta no es el JSON esperado.');
        }

        return $datos;
    }
}
