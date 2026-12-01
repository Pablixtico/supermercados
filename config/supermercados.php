<?php

/*
 * Configuración de los drivers de supermercados.
 *
 * En Laravel se publica con:
 *   php artisan vendor:publish --tag=supermercados-config
 */
return [

    // Qué supermercados se registran. Quita de aquí los que no uses.
    'enabled' => ['mercadona', 'consum', 'carrefour', 'alcampo', 'eroski'],

    'mercadona' => [
        // El almacén decide los precios de tu zona: se ve en las peticiones de
        // tienda.mercadona.es al poner el código postal (parámetro `wh`).
        'warehouse' => env('SUPERMERCADOS_MERCADONA_WH', '4315'),

        // Credenciales públicas del buscador que incrusta la propia web.
        'algolia_app_id' => env('SUPERMERCADOS_MERCADONA_ALGOLIA_APP', '7UZJKL1DJ0'),
        'algolia_api_key' => env('SUPERMERCADOS_MERCADONA_ALGOLIA_KEY', '9d8f2e39e90df472b4f2e559a116fe17'),
    ],

    'consum' => [
        'base_url' => env('SUPERMERCADOS_CONSUM_BASE', 'https://tienda.consum.es/api/rest/V1.0'),
    ],

    'carrefour' => [
        'base_url' => env('SUPERMERCADOS_CARREFOUR_BASE', 'https://www.carrefour.es'),
        'scope' => 'desktop',
    ],

    'alcampo' => [
        'base_url' => env('SUPERMERCADOS_ALCAMPO_BASE', 'https://www.compraonline.alcampo.es'),
    ],

    'eroski' => [
        // Hueco reservado: sin endpoints todavía.
    ],

];
