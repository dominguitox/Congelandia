<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    $this->actingAs(User::create(['nombre' => 'Admin', 'email' => 'inventario@test.cl', 'contrasena' => 'secret', 'rol' => 'Administrador', 'activo' => true]));
});

test('busca nombre o codigo en todo el catalogo sin alterar formularios ni totales', function () {
    for ($i = 1; $i <= 55; $i++) {
        Producto::create(['codigo' => sprintf('COD-%02d', $i), 'nombre' => sprintf('Producto %02d', $i)]);
    }
    $this->get(route('inventario.index', ['buscar' => 'cod-55']))->assertOk()
        ->assertViewHas('productos', fn ($productos) => $productos->count() === 55)
        ->assertViewHas('productosPagina', fn ($pagina) => $pagina->total() === 1 && $pagina->first()->codigo === 'COD-55')
        ->assertViewHas('valorInventario', fn ($valor) => $valor['excluidos'] === 55)
        ->assertSee('value="COD-01"', false);
    $this->get(route('inventario.index', ['buscar' => 'producto 55']))->assertOk()
        ->assertViewHas('productosPagina', fn ($pagina) => $pagina->total() === 1);
    $this->get(route('inventario.index', ['buscar' => 'inexistente']))->assertOk()
        ->assertSee('No hay productos que coincidan con la búsqueda')->assertSee('Limpiar búsqueda');
});

test('expone los datos secundarios y todos los ordenes en el formato compacto', function () {
    Producto::create(['codigo' => 'MOVIL-1', 'nombre' => 'Producto móvil']);
    $respuesta = $this->get(route('inventario.index', ['orden' => 'stock', 'direccion' => 'desc']));
    $respuesta->assertOk()->assertSee('inventario-orden-compacto', false)
        ->assertSee('aria-label="Ver detalle de Producto móvil (MOVIL-1)"', false)
        ->assertSee('data-proveedor="Sin proveedor"', false)->assertSee('data-categoria="Sin categoría"', false)
        ->assertSee('id="detalleProductoInventario"', false)
        ->assertSee('option value="stock" selected', false)
        ->assertSee('option value="desc" selected', false);
    foreach (['alerta', 'nombre', 'categoria', 'proveedor', 'costo', 'precio', 'stock'] as $columna) {
        $respuesta->assertSee('option value="'.$columna.'"', false);
    }
});

test('ordena ambas columnas en ambos sentidos con desempate por codigo', function (string $orden, string $direccion, array $esperado) {
    $a = Categoria::create(['nombre' => 'Alimentos']);
    $z = Categoria::create(['nombre' => 'Verduras']);
    Producto::create(['codigo' => 'B', 'nombre' => 'Beta', 'idCategoria' => $a->idCategoria]);
    Producto::create(['codigo' => 'A', 'nombre' => 'Beta', 'idCategoria' => $a->idCategoria]);
    Producto::create(['codigo' => 'C', 'nombre' => 'Alfa', 'idCategoria' => $z->idCategoria]);
    $this->get(route('inventario.index', compact('orden', 'direccion')))->assertOk()
        ->assertViewHas('productosPagina', fn ($pagina) => $pagina->pluck('codigo')->all() === $esperado);
})->with([
    ['nombre', 'asc', ['C', 'A', 'B']],
    ['nombre', 'desc', ['A', 'B', 'C']],
    ['categoria', 'asc', ['A', 'B', 'C']],
    ['categoria', 'desc', ['C', 'A', 'B']],
]);

test('ordena alertas, proveedor y valores numericos en ambos sentidos', function (string $orden, string $direccion, array $esperado) {
    $proveedorA = Proveedor::create(['nombre' => 'Alfa']);
    $proveedorZ = Proveedor::create(['nombre' => 'Zeta']);
    foreach ([
        ['codigo' => 'A', 'nombre' => 'Uno', 'precioVenta' => 20, 'stockInicial' => 12, 'precioCompra' => 12, 'idProveedor' => $proveedorZ->idProveedor],
        ['codigo' => 'B', 'nombre' => 'Dos', 'precioVenta' => 100, 'stockInicial' => 2, 'precioCompra' => 2, 'idProveedor' => $proveedorA->idProveedor],
    ] as $datos) {
        $this->post(route('productos.crearProducto'), $datos)->assertSessionHasNoErrors();
    }
    Producto::create(['codigo' => 'C', 'nombre' => 'Tres']);
    $this->get(route('inventario.index', compact('orden', 'direccion')))->assertOk()
        ->assertViewHas('productosPagina', fn ($pagina) => $pagina->pluck('codigo')->all() === $esperado)
        ->assertSee('name="orden" value="'.$orden.'"', false);
})->with([
    ['alerta', 'asc', ['C', 'B', 'A']],
    ['alerta', 'desc', ['A', 'B', 'C']],
    ['proveedor', 'asc', ['B', 'C', 'A']],
    ['proveedor', 'desc', ['A', 'C', 'B']],
    ['costo', 'asc', ['C', 'B', 'A']],
    ['costo', 'desc', ['A', 'B', 'C']],
    ['precio', 'asc', ['C', 'A', 'B']],
    ['precio', 'desc', ['B', 'A', 'C']],
    ['stock', 'asc', ['C', 'B', 'A']],
    ['stock', 'desc', ['A', 'B', 'C']],
]);

test('pagina luego de filtrar y conserva parametros en enlaces', function () {
    for ($i = 1; $i <= 60; $i++) {
        Producto::create(['codigo' => sprintf('C%02d', $i), 'nombre' => sprintf('Helado %02d', $i)]);
    }
    $this->get(route('inventario.index', ['buscar' => 'Helado', 'orden' => 'nombre', 'direccion' => 'desc', 'page' => 2]))
        ->assertOk()->assertViewHas('productosPagina', fn ($pagina) => $pagina->total() === 60
            && $pagina->first()->codigo === 'C10' && str_contains($pagina->url(1), 'direccion=desc')
            && str_contains($pagina->url(1), 'buscar=Helado'))
        ->assertViewHas('productos', fn ($productos) => $productos->count() === 60);
});

test('combina alertas de stock con búsqueda y orden sin perder el filtro en los controles', function () {
    foreach ([
        ['codigo' => 'BAJO', 'nombre' => 'Helado bajo', 'stockInicial' => 2],
        ['codigo' => 'NORMAL', 'nombre' => 'Helado normal', 'stockInicial' => 15],
        ['codigo' => 'OTRO', 'nombre' => 'Pan bajo', 'stockInicial' => 1],
    ] as $datos) {
        $this->post(route('productos.crearProducto'), $datos + ['precioVenta' => 100, 'precioCompra' => 50])
            ->assertSessionHasNoErrors();
    }

    $this->get(route('inventario.index', ['stock' => 'alerta', 'buscar' => 'Helado', 'orden' => 'stock', 'direccion' => 'desc']))
        ->assertOk()
        ->assertViewHas('productosPagina', fn ($pagina) => $pagina->pluck('codigo')->all() === ['BAJO'])
        ->assertViewHas('productos', fn ($productos) => $productos->count() === 3)
        ->assertSee('name="stock" value="alerta"', false)
        ->assertSee('stock=alerta', false);
});

test('ordena stock en el catalogo completo antes de paginar', function () {
    for ($i = 1; $i <= 51; $i++) {
        Producto::create(['codigo' => sprintf('C%02d', $i), 'nombre' => sprintf('Helado %02d', $i)]);
    }
    $this->post(route('productos.crearProducto'), [
        'codigo' => 'Z', 'nombre' => 'Helado con stock', 'precioVenta' => 100,
        'stockInicial' => 12, 'precioCompra' => 50,
    ])->assertSessionHasNoErrors();
    $this->get(route('inventario.index', ['buscar' => 'Helado', 'orden' => 'stock', 'direccion' => 'desc']))
        ->assertOk()->assertViewHas('productosPagina', fn ($pagina) => $pagina->total() === 52
            && $pagina->first()->codigo === 'Z' && str_contains($pagina->url(2), 'orden=stock'));
});

test('rechaza parametros de orden y busqueda invalidos', function () {
    $this->getJson(route('inventario.index', ['orden' => 'nombre desc; drop table producto']))->assertUnprocessable();
    $this->getJson(route('inventario.index', ['direccion' => 'otro']))->assertUnprocessable();
    $this->getJson(route('inventario.index', ['buscar' => ['invalido']]))->assertUnprocessable();
});

test('el valor global y su detalle no cambian al buscar ni al paginar', function () {
    $this->post(route('productos.crearProducto'), [
        'codigo' => 'VAL-1', 'nombre' => 'Helado valorado', 'precioVenta' => 1000.50,
        'stockInicial' => 3, 'precioCompra' => 250,
    ])->assertSessionHasNoErrors();
    for ($i = 1; $i <= 51; $i++) {
        Producto::create(['codigo' => sprintf('OTRO-%02d', $i), 'nombre' => sprintf('Otro %02d', $i)]);
    }
    foreach ([['buscar' => 'inexistente'], ['page' => 2]] as $parametros) {
        $this->get(route('inventario.index', $parametros))->assertOk()
            ->assertViewHas('valorInventario', fn ($valor) => $valor['totalCentavos'] === 300150
                && $valor['productos']->first()['subtotalCentavos'] === 300150)
            ->assertSee('$3.001,50')
            ->assertSee('Valor de compra')
            ->assertSee('No disponible')
            ->assertDontSee('Venta: stock × precio vigente, sin ofertas.')
            ->assertDontSee('Detalle del valor potencial de venta');
    }
});
