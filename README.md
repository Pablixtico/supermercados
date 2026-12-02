# Supermercados

Catálogos de supermercados españoles detrás de **un contrato común**: buscas «leche» igual en Mercadona que en Consum, y recibes los mismos DTOs. Pensado para consumirse desde Convivo y cualquier otro proyecto PHP.

> **Aviso**: ninguno de estos supermercados publica una API oficial. Este paquete habla con los endpoints internos de sus tiendas online, los mismos que usan sus webs. Pueden cambiar sin previo aviso y conviene usarlos con moderación (cachea los resultados; no hagas scraping masivo).

## Estado de cada driver

| Súper | Clave | Estado | Notas |
|---|---|---|---|
| Mercadona | `mercadona` | **Funciona** (comprobado en vivo el 2026-12-01) | API de tienda.mercadona.es + su buscador (Algolia). Precios por almacén (`warehouse`). |
| Consum | `consum` | **Funciona** (comprobado en vivo el 2026-12-01) | API REST de tienda.consum.es. Ojo: su `centAmount` llega en euros, no en céntimos; el driver ya lo corrige. |
| Carrefour | `carrefour` | **Funciona** (comprobado en vivo el 2026-12-01) | Vía Empathy.co, el buscador SaaS que usa su propia web, pensado para llamarse sin credenciales. `product()` sin integrar (no hay endpoint de ficha). |
| Alcampo | `alcampo` | **Funciona, con matiz** (comprobado en vivo el 2026-12-01) | API v6 de compraonline.alcampo.es. A veces exige configuración adicional de sesión; los detalles están comentados en `config/supermercados.php` y el error, cuando falta, explica qué hacer. |
| Eroski | `eroski` | Hueco reservado | Sin API JSON utilizable hoy; `available()` devuelve `false`. |

Este paquete no esquiva protecciones anti-bot: si un súper decide bloquear peticiones de servidor, el error se enseña tal cual.

«Experimental» significa: el mapeo está escrito contra la forma de respuesta conocida y fijada en los tests (`tests/DriversExperimentalesTest.php`), pero no hay contrato público que lo garantice. Si un súper cambia su API, ese test es el sitio donde actualizar la suposición.

## Instalación

Desde cualquier proyecto, vía el repositorio de GitHub:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/Pablixtico/supermercados" }
    ]
}
```

```bash
composer require pablogimenez/supermercados
```

Actualizar es `composer update pablogimenez/supermercados`. (Si el paquete está dado de alta en Packagist, el bloque `repositories` sobra.)

Para desarrollo local junto al paquete, un path repository con symlink hace que cada cambio se vea al instante:

```json
{
    "repositories": [
        { "type": "path", "url": "../Supermercados", "options": { "symlink": true } }
    ]
}
```

## Uso

### PHP a secas

```php
use Supermercados\Supermercados;

$supers = Supermercados::withDefaults([
    'mercadona' => ['warehouse' => '4315'],
]);

// Un súper concreto
$resultado = $supers->driver('mercadona')->search('leche entera', limit: 10);

foreach ($resultado->products as $producto) {
    // Dinero SIEMPRE en céntimos (int), nunca float.
    echo "{$producto->name}: {$producto->priceCents} cts\n";
}

// Todos a la vez: que uno falle no tira la búsqueda, su error viaja aparte.
$combinado = $supers->search('aceite de oliva');
$combinado->results;  // array<string, SearchResult> por clave de súper
$combinado->errors;   // array<string, string> con los que fallaron
```

### Laravel

El service provider se autodescubre y deja `Supermercados` como singleton:

```php
public function __invoke(Supermercados $supers)
{
    return $supers->driver('mercadona')->search(request('q'));
}
```

Configuración: `php artisan vendor:publish --tag=supermercados-config` y variables `SUPERMERCADOS_*` en `.env` (almacén de Mercadona, URLs base...).

### Ubicación: elegir la zona automáticamente

Pasa un **código postal** y Mercadona elige solo el almacén que fija los precios de esa zona (los demás súpers lo ignoran de momento). Global:

```php
$supers = Supermercados::withDefaults(['postal_code' => '08001']);
```

o por súper (`['mercadona' => ['postal_code' => '08001']]`), o fijando `warehouse` a mano para clavar una zona (gana sobre el CP). Sin ubicación, Mercadona usa un almacén por defecto. El mapa CP→almacén es por provincia y aproximado a propósito: las diferencias de precio entre almacenes son de céntimos, así que caer en el vecino no desvía el total.

> El token de Alcampo **no** depende de la ubicación: es anti-bot de sesión, no geografía. Se configura aparte (`waf_token`).

### En tests de quien consume el paquete

`Supermercados\Testing\FakeDriver` es un súper de mentira: se le dan los productos hechos y busca por nombre, sin red.

```php
$supers = (new Supermercados)->register(new FakeDriver([$leche, $pan], key: 'mercadona'));
```

## Añadir un supermercado

1. Implementa `Supermercados\Contracts\SupermarketDriver` (si habla HTTP, extiende `Drivers\HttpDriver`, que ya pone cliente, tiempos de espera y traducción de errores).
2. Convierte los precios con `Support\Money::toCents()`: fuera del driver no existe el float.
3. Si una operación aún no se puede, lanza `NotIntegrated`; si el súper entero está a medias, `available(): false` lo deja fuera de las búsquedas combinadas sin romper a nadie.
4. Regístralo: `$supers->register(new MiSuper($config))`, o añádelo a `Supermercados::withDefaults()` y a `config/supermercados.php` si va de serie.
5. Fija la forma de respuesta que asumes en un test con el cliente falso (`clienteFalso()` en `tests/Pest.php`).

## Calidad

```bash
vendor/bin/pest    # tests (sin red: Guzzle MockHandler)
vendor/bin/pint    # estilo
```
