<?php

use Supermercados\Support\Money;

test('convierte los formatos que mandan las APIs a céntimos', function (string|int|float $importe, int $centimos) {
    expect(Money::toCents($importe))->toBe($centimos);
})->with([
    'con punto' => ['1.55', 155],
    'con coma' => ['1,55', 155],
    'un decimal' => ['1.5', 150],
    'sin decimales' => ['3', 300],
    'entero' => [3, 300],
    'float' => [1.55, 155],
    'con símbolo' => ['2,38 €', 238],
    'tres decimales redondea' => ['2.999', 300],
    'tres decimales trunca' => ['2.994', 299],
    'negativo' => ['-1,10', -110],
]);

test('un importe irreconocible revienta en vez de colarse como cero', function () {
    Money::toCents('gratis');
})->throws(InvalidArgumentException::class);
