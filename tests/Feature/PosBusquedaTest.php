<?php

use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('el POS entrega código textual y nombre en las tarjetas de búsqueda', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    $user = User::create([
        'nombre' => 'Cajero POS',
        'email' => 'pos-busqueda@test.cl',
        'contrasena' => 'secret',
        'rol' => 'Cajero',
        'activo' => true,
    ]);
    Producto::create(['codigo' => '00123Ab', 'nombre' => 'Helado de Vainilla']);

    $this->actingAs($user)->get(route('pos.index'))
        ->assertOk()
        ->assertSee('data-id="00123Ab"', false)
        ->assertSee('data-nombre="Helado de Vainilla"', false)
        ->assertSee('id="buscarProducto"', false)
        ->assertSee('id="pos-sin-resultados"', false);
});
