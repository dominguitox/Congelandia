<?php

use App\Models\Categoria;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
});

test('el ajuste global filtra portada, catalogo y conteos sin modificar inventario', function () {
    $categoria = Categoria::create(['nombre' => 'Congelados']);
    $sinFotos = Categoria::create(['nombre' => 'Sin fotos']);
    Producto::create(['codigo' => 'CON', 'nombre' => 'Con imagen', 'idCategoria' => $categoria->idCategoria]);
    Producto::create(['codigo' => 'SIN', 'nombre' => 'Sin imagen', 'idCategoria' => $categoria->idCategoria]);
    Producto::create(['codigo' => 'FALTA', 'nombre' => 'Archivo ausente', 'idCategoria' => $sinFotos->idCategoria]);
    ImagenProducto::create(['codigoProducto' => 'CON', 'rutaImagen' => 'images/productos/1791667600_empanadas.jpg']);
    ImagenProducto::create(['codigoProducto' => 'FALTA', 'rutaImagen' => 'images/productos/no-existe.jpg']);

    $this->get('/catalogo')->assertOk()->assertSeeText('Sin imagen')->assertSeeText('Archivo ausente');
    $admin = User::create(['nombre' => 'Admin', 'email' => 'catalogo@test.cl',
        'contrasena' => bcrypt('secreto'), 'rol' => 'Administrador', 'activo' => true]);
    $this->actingAs($admin)->put(route('ajustes.catalogo.update'), ['solo_con_imagen' => '1'])
        ->assertRedirect(route('ajustes.index'));

    foreach (['/', '/catalogo', '/catalogo?q=imagen'] as $url) {
        $this->get($url)->assertOk()->assertSeeText('Con imagen')->assertDontSeeText('Sin imagen')
            ->assertDontSeeText('Archivo ausente');
    }
    $this->get('/catalogo')->assertViewHas('totalProductos', 1)
        ->assertViewHas('categorias', fn ($categorias) => $categorias->count() === 1 && $categorias->first()->productos_count === 1);
    expect(Producto::count())->toBe(3);

    $this->put(route('ajustes.catalogo.update'), ['solo_con_imagen' => '0']);
    $this->get('/catalogo')->assertSeeText('Sin imagen')->assertSeeText('Archivo ausente');
});

test('solo administradores pueden cambiar el catalogo y se validan las opciones', function () {
    $this->put(route('ajustes.catalogo.update'), ['solo_con_imagen' => '1'])->assertRedirect(route('login'));
    $cajero = User::create(['nombre' => 'Cajero', 'email' => 'cajero-catalogo@test.cl',
        'contrasena' => bcrypt('secreto'), 'rol' => 'Cajero', 'activo' => true]);
    $this->actingAs($cajero)->put(route('ajustes.catalogo.update'), ['solo_con_imagen' => '1'])->assertNotFound();
    $admin = User::create(['nombre' => 'Admin', 'email' => 'admin-catalogo@test.cl',
        'contrasena' => bcrypt('secreto'), 'rol' => 'Administrador', 'activo' => true]);
    $this->actingAs($admin)->putJson(route('ajustes.catalogo.update'), ['solo_con_imagen' => 'otro'])->assertUnprocessable();
    $this->get('/catalogo')->assertOk();
});
