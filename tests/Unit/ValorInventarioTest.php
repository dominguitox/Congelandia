<?php

use App\Services\ValorInventario;

test('calcula el detalle y el total con precios de venta en centavos', function () {
    $resultado = ValorInventario::calcular(collect([
        (object) ['nombre' => 'A', 'codigo' => '1', 'stock' => 3, 'precio' => '10.25'],
        (object) ['nombre' => 'B', 'codigo' => '2', 'stock' => 2, 'precio' => '4.10'],
        (object) ['nombre' => 'C', 'codigo' => '3', 'stock' => 0, 'precio' => '0'],
        (object) ['nombre' => 'D', 'codigo' => '4', 'stock' => 2, 'precio' => null],
    ]));
    expect($resultado['totalCentavos'])->toBe(3895)
        ->and($resultado['productos']->pluck('subtotalCentavos')->all())->toBe([3075, 820, 0])
        ->and($resultado['excluidos'])->toBe(1);
});

test('maneja el catalogo vacio o sin valores utilizables', function () {
    expect(ValorInventario::calcular(collect())['totalCentavos'])->toBe(0);
    $resultado = ValorInventario::calcular(collect([(object) ['stock' => 1, 'precio' => null]]));
    expect($resultado['totalCentavos'])->toBe(0)->and($resultado['productos'])->toBeEmpty()->and($resultado['excluidos'])->toBe(1);
});
