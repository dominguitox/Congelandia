<?php

test('el sitemap es publico, contiene solo paginas publicas y genera URLs del dominio solicitado', function () {
    $response = $this->get('https://tienda.prueba/sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('https://tienda.prueba/', false)
        ->assertSee('https://tienda.prueba/catalogo', false)
        ->assertSee('https://tienda.prueba/contacto', false)
        ->assertDontSee('/login', false)
        ->assertDontSee('/dashboard', false)
        ->assertDontSee('/offline', false);

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();

    $xml->registerXPathNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $locations = array_map(
        fn ($location) => (string) $location,
        $xml->xpath('//sm:url/sm:loc'),
    );
    expect($locations)->toBe([
        'https://tienda.prueba',
        'https://tienda.prueba/catalogo',
        'https://tienda.prueba/contacto',
    ]);
});

test('robots conserva sus reglas y anuncia el sitemap para el dominio de la instalación', function () {
    $this->get('https://tienda.prueba/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee("User-agent: *\nDisallow:\n", false)
        ->assertSee('Sitemap: https://tienda.prueba/sitemap.xml', false);
});
