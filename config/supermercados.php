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

    // Ubicación por defecto (código postal). Llega a todos los drivers; hoy solo
    // Mercadona la usa, para elegir el almacén que fija sus precios. Quien consume
    // el paquete puede pasar un postal_code por búsqueda y este queda de reserva.
    'postal_code' => env('SUPERMERCADOS_CP'),

    'mercadona' => [
        // El almacén decide los precios de tu zona. Déjalo vacío para que se elija
        // solo a partir del código postal (ver `postal_code` arriba); fíjalo solo
        // para clavar una zona concreta (gana sobre el CP). Códigos tipo 'vlc1',
        // 'mad1', 'bcn1', 'svq1', 'alc1'...
        'warehouse' => env('SUPERMERCADOS_MERCADONA_WH'),

        // Credenciales públicas del buscador que incrusta la propia web.
        'algolia_app_id' => env('SUPERMERCADOS_MERCADONA_ALGOLIA_APP', '7UZJKL1DJ0'),
        'algolia_api_key' => env('SUPERMERCADOS_MERCADONA_ALGOLIA_KEY', '9d8f2e39e90df472b4f2e559a116fe17'),
    ],

    'consum' => [
        'base_url' => env('SUPERMERCADOS_CONSUM_BASE', 'https://tienda.consum.es/api/rest/V1.0'),
    ],

    'carrefour' => [
        // El buscador real de carrefour.es es Empathy.co y no pide credenciales.
        'empathy_base' => env('SUPERMERCADOS_CARREFOUR_EMPATHY', 'https://api.empathy.co/search/v1/query/carrefour'),
        'base_url' => env('SUPERMERCADOS_CARREFOUR_BASE', 'https://www.carrefour.es'),
        'catalog' => env('SUPERMERCADOS_CARREFOUR_CATALOG', 'FOOD'),
        'store' => env('SUPERMERCADOS_CARREFOUR_STORE', '005290'),
    ],

    'alcampo' => [
        'base_url' => env('SUPERMERCADOS_ALCAMPO_BASE', 'https://www.compraonline.alcampo.es'),

        // Su búsqueda está detrás de AWS WAF: copia aquí la cookie `aws-waf-token`
        // de tu navegador tras entrar en la tienda (caduca; hay que renovarla).
        'waf_token' => env('SUPERMERCADOS_ALCAMPO_WAF_TOKEN'),
    ],

    'eroski' => [
        // Hueco reservado: sin endpoints todavía.
    ],

];
