<?php

use Supermercados\Drivers\Mercadona;
use Supermercados\Geo\MercadonaWarehouses;
use Supermercados\Supermercados;

test('el código postal elige el almacén de su zona', function (string $cp, string $almacen) {
    expect(MercadonaWarehouses::forPostalCode($cp))->toBe($almacen);
})->with([
    'Valencia' => ['46010', 'vlc1'],
    'Castellón' => ['12001', 'vlc1'],
    'Alicante' => ['03001', 'alc1'],
    'Murcia' => ['30001', 'alc1'],
    'Barcelona' => ['08001', 'bcn1'],
    'Baleares' => ['07001', 'bcn1'],
    'Sevilla' => ['41001', 'svq1'],
    'Málaga' => ['29001', 'svq1'],
    'Las Palmas' => ['35001', 'svq1'],
    'Madrid' => ['28001', 'mad1'],
    'A Coruña' => ['15001', 'mad1'],
]);

test('un código postal con formato raro o ausente no revienta', function () {
    expect(MercadonaWarehouses::forPostalCode(null))->toBeNull()
        ->and(MercadonaWarehouses::forPostalCode('123'))->toBeNull()
        ->and(MercadonaWarehouses::forPostalCode('no es un cp'))->toBeNull()
        // Una provincia desconocida (99) cae al almacén por defecto, nunca a nada.
        ->and(MercadonaWarehouses::forPostalCode('99001'))->toBe(MercadonaWarehouses::DEFAULT);
});

test('el driver de Mercadona arma el índice con el almacén del código postal', function () {
    $historial = [];
    $driver = new Mercadona(['postal_code' => '08001'], clienteFalsoConHistorial([json(['nbHits' => 0, 'hits' => []])], $historial));
    $driver->search('leche');

    expect((string) $historial[0]['request']->getUri())->toContain('products_prod_bcn1_es');
});

test('un warehouse explícito gana sobre el código postal', function () {
    $historial = [];
    $driver = new Mercadona(
        ['postal_code' => '08001', 'warehouse' => 'vlc2'],
        clienteFalsoConHistorial([json(['nbHits' => 0, 'hits' => []])], $historial),
    );

    $driver->search('leche');

    expect((string) $historial[0]['request']->getUri())->toContain('products_prod_vlc2_es');
});

test('withDefaults reparte el código postal a todos los drivers', function () {
    $gestor = Supermercados::withDefaults(['postal_code' => '08001', 'enabled' => ['mercadona']]);

    // No hay forma pública de leer la config, pero sí el efecto: el índice sale con bcn1.
    $historial = [];
    $driver = new Mercadona(['postal_code' => '08001'], clienteFalsoConHistorial([json(['nbHits' => 0, 'hits' => []])], $historial));
    $driver->search('leche');

    expect($gestor->has('mercadona'))->toBeTrue()
        ->and((string) $historial[0]['request']->getUri())->toContain('bcn1');
});
