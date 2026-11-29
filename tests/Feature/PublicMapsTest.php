<?php

use Illuminate\Support\Facades\Artisan;

test('contacto muestra el enlace y el mapa insertado configurados', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    $link = 'https://maps.app.goo.gl/nU61f227TJQ4i6saA';
    $embed = 'https://www.google.com/maps/embed?pb=!1m18!2sCongelandia';
    config(['public.contacto.maps_url' => $link, 'public.contacto.maps_embed_url' => $embed]);

    $this->get('/contacto')->assertOk()
        ->assertSee('href="'.$link.'"', false)
        ->assertSee('src="'.$embed.'"', false)
        ->assertSee('title="Ubicación de Congelandia en Google Maps"', false)
        ->assertSee('loading="lazy"', false)
        ->assertDontSee('Antes de venir');
});

test('contacto rechaza enlaces de mapas inseguros y usa la dirección como alternativa', function ($link, $embed) {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config(['public.contacto.maps_url' => $link, 'public.contacto.maps_embed_url' => $embed]);

    $this->get('/contacto')->assertOk()
        ->assertSee('https://www.google.com/maps/search/?api=1', false)
        ->assertDontSee('<iframe', false);
})->with([
    'vacíos' => ['', ''],
    'protocolo inseguro' => ['javascript:alert(1)', 'http://www.google.com/maps/embed?pb=1'],
    'dominio falso' => ['https://maps.app.goo.gl.ejemplo.com/a', 'https://www.google.com.ejemplo.com/maps/embed?pb=1'],
    'rutas ajenas' => ['https://www.google.com/otro', 'https://www.google.com/maps/place/ejemplo'],
    'credenciales' => ['https://usuario@maps.app.goo.gl/a', 'https://usuario@www.google.com/maps/embed?pb=1'],
]);
