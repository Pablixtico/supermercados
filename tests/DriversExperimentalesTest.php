<?php

use Supermercados\Drivers\Alcampo;
use Supermercados\Drivers\Carrefour;
use Supermercados\Drivers\Consum;
use Supermercados\Drivers\Eroski;
use Supermercados\Exceptions\NotIntegrated;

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

test('alcampo mapea el mapa de entidades de su buscador', function () {
    $driver = new Alcampo(http: clienteFalso([json([
        'entities' => [
            'product' => [
                'p-1' => [
                    'productId' => 'p-1',
                    'name' => 'Leche entera Auchan',
                    'brand' => 'Auchan',
                    'available' => true,
                    'image' => ['src' => 'https://alcampo.es/leche.jpg'],
                    'price' => [
                        'current' => ['amount' => '0.89', 'currency' => 'EUR'],
                        'unit' => ['label' => 'l', 'current' => ['amount' => '0.89']],
                    ],
                ],
                // Sin precio: descartado.
                'p-2' => ['productId' => 'p-2', 'name' => 'Sin precio'],
            ],
        ],
    ])]));

    $resultado = $driver->search('leche');

    expect($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->priceCents)->toBe(89)
        ->and($resultado->products[0]->unitPriceCents)->toBe(89)
        ->and($resultado->products[0]->unitMeasure)->toBe('l');
});

test('carrefour mapea los docs de su buscador y completa las URLs relativas', function () {
    $driver = new Carrefour(http: clienteFalso([json([
        'content' => [
            'numFound' => 1,
            'docs' => [[
                'product_id' => 'R-521',
                'display_name' => 'Leche entera Carrefour',
                'brand' => 'Carrefour',
                'active_price' => 0.92,
                'image_path' => '/img/leche.jpg',
                'url' => '/p/leche-entera/R-521',
            ]],
        ],
    ])]));

    $resultado = $driver->search('leche');

    expect($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->priceCents)->toBe(92)
        ->and($resultado->products[0]->imageUrl)->toBe('https://www.carrefour.es/img/leche.jpg')
        ->and($resultado->products[0]->shareUrl)->toBe('https://www.carrefour.es/p/leche-entera/R-521');
});

test('las operaciones sin integrar lo dicen claro en vez de inventarse datos', function () {
    expect(fn () => (new Carrefour)->product('R-521'))->toThrow(NotIntegrated::class, 'carrefour')
        ->and(fn () => (new Eroski)->search('leche'))->toThrow(NotIntegrated::class, 'eroski')
        ->and((new Eroski)->available())->toBeFalse();
});
