<?php

use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
});

test('cada página pública tiene su propio título y una URL canónica sin parámetros', function ($path, $canonical, $title) {
    $this->get('https://tienda.prueba'.$path)
        ->assertOk()
        ->assertSee('<title>'.$title.'</title>', false)
        ->assertSee('<link rel="canonical" href="https://tienda.prueba'.$canonical.'">', false)
        ->assertSee('<meta property="og:url" content="https://tienda.prueba'.$canonical.'">', false)
        ->assertSee('<meta property="og:locale" content="es_CL">', false)
        ->assertSee('<meta name="description" content="', false)
        ->assertDontSee('<meta name="robots"', false);
})->with([
    ['/?utm_source=prueba', '', 'Congelandia | Productos congelados en Talca'],
    ['/catalogo?orden=precio-asc', '/catalogo', 'Catálogo de congelados y precios | Congelandia Talca'],
    ['/contacto', '/contacto', 'Ubicación, horarios y contacto | Congelandia Talca'],
]);

test('las búsquedas internas no se indexan y conservan la canónica del catálogo', function () {
    $this->get('https://tienda.prueba/catalogo?q=empanadas')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('<link rel="canonical" href="https://tienda.prueba/catalogo">', false);
});

test('la portada publica datos estructurados de la tienda cuando hay una ubicación configurada', function () {
    config([
        'public.contacto.telefono' => '+56 9 3394 3908',
        'public.contacto.direccion' => '27 Sur #249, Talca',
        'public.contacto.maps_url' => 'https://maps.app.goo.gl/nU61f227TJQ4i6saA',
        'public.contacto.instagram' => 'congelandia.talca',
    ]);

    $html = $this->get('https://tienda.prueba/')->assertOk()->getContent();
    expect(preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches))->toBe(1);
    $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

    expect($schema['@type'])->toBe('Store')
        ->and($schema['telephone'])->toBe('+56933943908')
        ->and($schema['address']['streetAddress'])->toBe('27 Sur #249, Talca')
        ->and($schema['address']['addressLocality'])->toBe('Talca')
        ->and($schema['hasMap'])->toBe('https://maps.app.goo.gl/nU61f227TJQ4i6saA')
        ->and($schema['sameAs'])->toBe(['https://www.instagram.com/congelandia.talca/']);
});
