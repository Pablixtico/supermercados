<?php

use GuzzleHttp\Psr7\Response;
use Supermercados\Drivers\Alcampo;
use Supermercados\Drivers\Carrefour;
use Supermercados\Drivers\Consum;
use Supermercados\Drivers\Eroski;
use Supermercados\Exceptions\NotIntegrated;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;

/*
 * Los drivers experimentales no tienen contrato público: estos tests fijan por
 * escrito la forma de respuesta que asumimos. Si un súper cambia su API, el test
 * es el sitio donde actualizar la suposición junto con el mapeo.
 */

test('consum mapea la respuesta real de su buscador', function () {
    // Forma comprobada contra la API real el 2026-12-01. La trampa: `centAmount`
    // llega en EUROS con decimales, no en céntimos, por mucho que se llame así.
    $driver = new Consum(http: clienteFalso([json([
        'catalog' => [
            'totalCount' => 27,
            'products' => [[
                'id' => 5931,
                'code' => '7080596',
                'productData' => [
                    'name' => 'Leche Entera Brik',
                    'brand' => ['id' => 'CONSUM', 'name' => 'CONSUM'],
                    'description' => 'Leche Entera Brik 1 L',
                    'imageURL' => 'https://cdn-consum.aktiosdigitalservices.com/7080596.jpg',
                    'url' => 'https://tienda.consum.es/es/p/leche-entera-brik/7080596',
                ],
                'priceData' => [
                    'prices' => [[
                        'id' => 'PRICE',
                        'value' => ['centAmount' => 0.96, 'centUnitAmount' => 0.96],
                    ]],
                    'unitPriceUnitType' => '1 L',
                ],
            ]],
        ],
    ])]));

    $resultado = $driver->search('leche');

    expect($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->id)->toBe('5931')
        ->and($resultado->products[0]->priceCents)->toBe(96)
        ->and($resultado->products[0]->unitPriceCents)->toBe(96)
        ->and($resultado->products[0]->unitMeasure)->toBe('1 L')
        ->and($resultado->products[0]->brand)->toBe('CONSUM')
        ->and($resultado->total)->toBe(27);
});

// Forma real de Alcampo (v6 product-pages), comprobada en vivo el 2026-12-01.
function respuestaAlcampo(): array
{
    return [
        'productGroups' => [[
            'type' => 'REGULAR',
            'decoratedProducts' => [
                [
                    'productId' => '6ab4700b-58f9-4d2c-942a-7ddce3286b57',
                    'retailerProductId' => '54178',
                    'name' => 'AUCHAN Leche entera de vaca 6 x 1 l',
                    'brand' => 'PRODUCTO ALCAMPO',
                    'packSizeDescription' => '6000ml',
                    'price' => ['amount' => '5.76', 'currency' => 'EUR'],
                    'unitPrice' => ['price' => ['amount' => '0.96'], 'unitName' => 'PER_LITRE'],
                    'available' => true,
                    'image' => ['src' => 'https://www.compraonline.alcampo.es/images-v3/leche.jpg'],
                    'categoryPath' => ['Leche, Huevos, Yogures y Lácteos', 'Leche'],
                ],
                // Sin precio: descartado.
                ['retailerProductId' => '999', 'name' => 'Sin precio'],
            ],
        ]],
        'metadata' => [],
    ];
}

test('alcampo aplana los grupos de su buscador a productos', function () {
    $driver = new Alcampo(http: clienteFalso([json(respuestaAlcampo())]));

    $resultado = $driver->search('leche');

    expect($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->id)->toBe('54178')
        ->and($resultado->products[0]->priceCents)->toBe(576)
        ->and($resultado->products[0]->unitPriceCents)->toBe(96)
        ->and($resultado->products[0]->unitMeasure)->toBe('l')
        ->and($resultado->products[0]->packaging)->toBe('6000ml')
        ->and($resultado->products[0]->categories)->toBe(['Leche, Huevos, Yogures y Lácteos', 'Leche']);
});

test('alcampo saca la ficha buscando por id y exigiendo coincidencia exacta', function () {
    $driver = new Alcampo(http: clienteFalso([json(respuestaAlcampo()), json(respuestaAlcampo())]));

    expect($driver->product('54178')->name)->toContain('Leche entera');

    expect(fn () => $driver->product('00000'))
        ->toThrow(ProductNotFound::class, '00000');
});

test('alcampo manda el token del WAF como cookie si está configurado', function () {
    $historial = [];
    $driver = new Alcampo(
        ['waf_token' => 'abc:def'],
        clienteFalsoConHistorial([json(respuestaAlcampo())], $historial),
    );

    $driver->search('leche');

    expect($historial[0]['request']->getHeaderLine('Cookie'))->toBe('aws-waf-token=abc:def')
        ->and($historial[0]['request']->getHeaderLine('User-Agent'))->toContain('Mozilla');
});

test('el desafío de AWS WAF llega como un error que explica qué hacer', function () {
    $driver = new Alcampo(http: clienteFalso([
        new Response(202, ['x-amzn-waf-action' => 'challenge'], ''),
    ]));

    $driver->search('leche');
})->throws(RequestFailed::class, 'aws-waf-token');

// Forma real de Carrefour vía Empathy.co, comprobada en vivo el 2026-12-01.
test('carrefour mapea el catálogo de Empathy y completa las URLs relativas', function () {
    $driver = new Carrefour(http: clienteFalso([json([
        'catalog' => [
            'numFound' => 39,
            'content' => [[
                'product_id' => '521006992',
                'display_name' => 'Leche entera Carrefour brik 1 l.',
                'brand' => 'CARREFOUR',
                'active_price' => 0.96,
                'list_price' => 0.96,
                'measure_unit' => 'l',
                'recipient' => '1 l.',
                'sale_point_available' => true,
                'image_for_play_service' => 'https://static.carrefour.es/hd_350x_/img_pim_food/231395_00_1.jpg',
                'url_for_play_service' => '/supermercado/leche-entera-carrefour-brik-1-l/R-521006992/p',
            ]],
        ],
    ])]));

    $resultado = $driver->search('leche');

    expect($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->id)->toBe('521006992')
        ->and($resultado->products[0]->priceCents)->toBe(96)
        ->and($resultado->products[0]->packaging)->toBe('1 l.')
        ->and($resultado->products[0]->imageUrl)->toContain('static.carrefour.es')
        ->and($resultado->products[0]->shareUrl)->toBe('https://www.carrefour.es/supermercado/leche-entera-carrefour-brik-1-l/R-521006992/p')
        ->and($resultado->total)->toBe(39);
});

test('las operaciones sin integrar lo dicen claro en vez de inventarse datos', function () {
    expect(fn () => (new Carrefour)->product('R-521'))->toThrow(NotIntegrated::class, 'carrefour')
        ->and(fn () => (new Eroski)->search('leche'))->toThrow(NotIntegrated::class, 'eroski')
        ->and((new Eroski)->available())->toBeFalse();
});
