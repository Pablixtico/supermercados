<?php

namespace Supermercados;

use GuzzleHttp\ClientInterface;
use Supermercados\Contracts\SupermarketDriver;
use Supermercados\Drivers\Alcampo;
use Supermercados\Drivers\Carrefour;
use Supermercados\Drivers\Consum;
use Supermercados\Drivers\Eroski;
use Supermercados\Drivers\Mercadona;
use Supermercados\DTO\MultiSearchResult;
use Supermercados\Exceptions\SupermercadosException;
use Supermercados\Exceptions\UnknownSupermarket;

/**
 * El punto de entrada del paquete: un registro de drivers y las operaciones que
 * cruzan varios supermercados a la vez.
 */
final class Supermercados
{
    /** @var array<string, SupermarketDriver> */
    private array $drivers = [];

    public function register(SupermarketDriver $driver): self
    {
        $this->drivers[$driver->key()] = $driver;

        return $this;
    }

    /** @throws UnknownSupermarket */
    public function driver(string $key): SupermarketDriver
    {
        return $this->drivers[$key] ?? throw new UnknownSupermarket($key);
    }

    public function has(string $key): bool
    {
        return isset($this->drivers[$key]);
    }

    /** Todos los registrados, operativos o no. @return array<string, SupermarketDriver> */
    public function all(): array
    {
        return $this->drivers;
    }

    /** Solo los que de verdad saben buscar hoy. @return array<string, SupermarketDriver> */
    public function available(): array
    {
        return array_filter($this->drivers, fn (SupermarketDriver $driver) => $driver->available());
    }

    /**
     * Busca en todos los supermercados operativos.
     *
     * Que uno falle no tira la búsqueda: su error queda recogido en el resultado
     * y los demás responden igual.
     */
    public function search(string $query, int $limit = 10): MultiSearchResult
    {
        $resultados = [];
        $errores = [];

        foreach ($this->available() as $key => $driver) {
            try {
                $resultados[$key] = $driver->search($query, $limit);
            } catch (SupermercadosException $excepcion) {
                $errores[$key] = $excepcion->getMessage();
            }
        }

        return new MultiSearchResult($resultados, $errores);
    }

    /**
     * El gestor con los cinco supermercados de serie.
     *
     * @param  array<string, mixed>  $config  Con la misma forma que config/supermercados.php:
     *                                        'enabled' => claves activas, y un bloque por súper.
     *                                        Un 'postal_code' en la raíz llega a todos los
     *                                        drivers (cada uno decide si le sirve: Mercadona
     *                                        elige con él su almacén; el resto lo ignoran).
     * @param  ClientInterface|null  $http  Cliente compartido, inyectable para tests.
     */
    public static function withDefaults(array $config = [], ?ClientInterface $http = null): self
    {
        $deSerie = [
            'mercadona' => Mercadona::class,
            'consum' => Consum::class,
            'carrefour' => Carrefour::class,
            'alcampo' => Alcampo::class,
            'eroski' => Eroski::class,
        ];

        $activos = $config['enabled'] ?? array_keys($deSerie);
        $postal = $config['postal_code'] ?? null;
        $gestor = new self;

        foreach ($deSerie as $key => $driver) {
            if (in_array($key, $activos, true)) {
                $propia = $config[$key] ?? [];

                // La ubicación global llega a cada driver, salvo que ya traiga la suya.
                if ($postal !== null && ! isset($propia['postal_code'])) {
                    $propia['postal_code'] = $postal;
                }

                $gestor->register(new $driver($propia, $http));
            }
        }

        return $gestor;
    }
}
