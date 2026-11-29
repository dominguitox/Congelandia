<?php

use Illuminate\Support\Facades\Artisan;

test('el sitio público mantiene hielo pese a preferencias y parámetros antiguos', function ($page, $query) {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config(['public.estilo_default' => 'feria', 'public.selector_estilos' => true]);

    $this->withSession(['public_estilo' => 'fresco', 'public_selector' => true])
        ->get($page.$query)
        ->assertOk()
        ->assertSee('data-estilo="hielo"', false)
        ->assertDontSee('has-stylebar')
        ->assertDontSee('pub-stylebar')
        ->assertDontSee('Vista previa de estilos')
        ->assertSessionHas('public_estilo', 'fresco')
        ->assertSessionHas('public_selector', true);
})->with([
    'inicio sin parámetros' => ['/', ''],
    'inicio con feria' => ['/', '?estilo=feria&selector=0'],
    'catálogo con fresco' => ['/catalogo', '?estilo=fresco&selector=1'],
    'contacto con mercado' => ['/contacto', '?estilo=mercado&selector=1'],
    'contacto con parámetro inválido' => ['/contacto', '?estilo=otro'],
]);
