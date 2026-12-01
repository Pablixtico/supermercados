<?php

use Supermercados\Drivers\Mercadona;
use Supermercados\Exceptions\ProductNotFound;
use Supermercados\Exceptions\RequestFailed;

test('la búsqueda mapea los hits de Algolia a productos en céntimos', function () {
    $driver = new Mercadona(http: clienteFalso([json([
        'nbHits' => 2,
        'hits' => [
            [
                'id' => '4066',
                'display_name' => 'Leche entera Hacendado',
                'thumbnail' => 'https://prod-mercadona.imgix.net/images/leche.jpg',
                'share_url' => 'https://tienda.mercadona.es/product/4066',
                'price_instructions' => [
                    'unit_price' => '0.98',
                    'bulk_price' => '0.98',
                    'reference_format' => 'L',
                ],
                'categories' => [['name' => 'Leche y bebidas vegetales']],
            ],
            // Sin precio: no sirve aguas abajo y se descarta.
            ['id' => '9999', 'display_name' => 'Descatalogado', 'price_instructions' => []],
        ],
    ])]));

    $resultado = $driver->search('leche');

    expect($resultado->supermarket)->toBe('mercadona')
        ->and($resultado->total)->toBe(2)
        ->and($resultado->products)->toHaveCount(1)
        ->and($resultado->products[0]->id)->toBe('4066')
        ->and($resultado->products[0]->priceCents)->toBe(98)
        ->and($resultado->products[0]->unitPriceCents)->toBe(98)
        ->and($resultado->products[0]->unitMeasure)->toBe('L')
        ->and($resultado->products[0]->categories)->toBe(['Leche y bebidas vegetales']);
});

test('la ficha de producto se mapea con su rama de categorías', function () {
    $driver = new Mercadona(http: clienteFalso([json([
        'id' => '4066',
        'display_name' => 'Leche entera Hacendado',
        'brand' => 'Hacendado',
        'packaging' => 'Brik 1 L',
        'share_url' => 'https://tienda.mercadona.es/product/4066',
        'photos' => [['regular' => 'https://prod-mercadona.imgix.net/images/leche-grande.jpg']],
        'price_instructions' => ['unit_price' => '0.98', 'bulk_price' => '0.98', 'reference_format' => 'L'],
        'categories' => [[
            'name' => 'Lácteos',
            'categories' => [['name' => 'Leche']],
        ]],
    ])]));

    $producto = $driver->product('4066');

    expect($producto->name)->toBe('Leche entera Hacendado')
        ->and($producto->brand)->toBe('Hacendado')
        ->and($producto->packaging)->toBe('Brik 1 L')
        ->and($producto->priceCents)->toBe(98)
        ->and($producto->categories)->toBe(['Lácteos', 'Leche'])
        ->and($producto->imageUrl)->toContain('leche-grande');
});

test('un 404 en la ficha es ProductNotFound, no un error genérico', function () {
    $driver = new Mercadona(http: clienteFalso([json([], 404)]));

    $driver->product('no-existe');
})->throws(ProductNotFound::class, 'no-existe');

test('un 500 llega como RequestFailed con el supermercado delante', function () {
    $driver = new Mercadona(http: clienteFalso([json([], 500)]));

    try {
        $driver->search('leche');
        $this->fail('Tendría que haber reventado.');
    } catch (RequestFailed $excepcion) {
        expect($excepcion->supermarket)->toBe('mercadona')
            ->and($excepcion->status)->toBe(500)
            ->and($excepcion->getMessage())->toContain('[mercadona]');
    }
});
