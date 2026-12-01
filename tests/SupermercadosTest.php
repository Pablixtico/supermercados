<?php

use Supermercados\Contracts\SupermarketDriver;
use Supermercados\Drivers\Eroski;
use Supermercados\DTO\Product;
use Supermercados\DTO\SearchResult;
use Supermercados\Exceptions\RequestFailed;
use Supermercados\Exceptions\UnknownSupermarket;
use Supermercados\Supermercados;
use Supermercados\Testing\FakeDriver;

function producto(string $super, string $id, string $nombre, int $centimos): Product
{
    return new Product(supermarket: $super, id: $id, name: $nombre, brand: null, priceCents: $centimos);
}

test('un supermercado se registra y se recupera por su clave', function () {
    $gestor = (new Supermercados)->register(new FakeDriver([], 'mercadona'));

    expect($gestor->has('mercadona'))->toBeTrue()
        ->and($gestor->driver('mercadona')->key())->toBe('mercadona')
        ->and($gestor->has('eroski'))->toBeFalse();
});

test('pedir un supermercado que no existe revienta con su clave en el mensaje', function () {
    (new Supermercados)->driver('lidl');
})->throws(UnknownSupermarket::class, 'lidl');

test('los huecos reservados no entran en las búsquedas combinadas', function () {
    $gestor = (new Supermercados)
        ->register(new FakeDriver([producto('fake', '1', 'Leche entera', 95)]))
        ->register(new Eroski);

    expect($gestor->all())->toHaveCount(2)
        ->and($gestor->available())->toHaveKeys(['fake'])
        ->and($gestor->search('leche')->results)->toHaveKeys(['fake']);
});

test('que un súper falle no tira la búsqueda combinada', function () {
    $roto = new class implements SupermarketDriver
    {
        public function key(): string
        {
            return 'roto';
        }

        public function name(): string
        {
            return 'Roto';
        }

        public function available(): bool
        {
            return true;
        }

        public function search(string $query, int $limit = 20): SearchResult
        {
            throw new RequestFailed($this->key(), 'El servidor respondió 500.', 500);
        }

        public function product(string $id): Product
        {
            throw new RequestFailed($this->key(), 'El servidor respondió 500.', 500);
        }
    };

    $resultado = (new Supermercados)
        ->register(new FakeDriver([producto('fake', '1', 'Leche entera', 95), producto('fake', '2', 'Pan', 80)]))
        ->register($roto)
        ->search('leche');

    expect($resultado->results)->toHaveKeys(['fake'])
        ->and($resultado->errors)->toHaveKey('roto')
        ->and($resultado->products())->toHaveCount(1)
        ->and($resultado->products()[0]->priceCents)->toBe(95);
});

test('withDefaults registra los cinco y respeta la lista de activos', function () {
    expect(Supermercados::withDefaults()->all())
        ->toHaveKeys(['mercadona', 'consum', 'carrefour', 'alcampo', 'eroski']);

    expect(Supermercados::withDefaults(['enabled' => ['mercadona']])->all())
        ->toHaveKeys(['mercadona'])
        ->toHaveCount(1);
});
