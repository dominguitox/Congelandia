<?php

use Illuminate\Support\Facades\Artisan;

test('los enlaces públicos de Instagram se normalizan o se omiten', function ($value, $expected) {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config(['public.contacto.instagram' => $value]);

    foreach (['/', '/catalogo', '/contacto'] as $page) {
        $response = $this->get($page)->assertOk();
        if ($expected === null) {
            $response->assertDontSee('instagram.com/', false)
                ->assertDontSee('Revisar Instagram');
        } else {
            $response->assertSee('href="'.$expected.'"', false);
            $label = str_contains($expected, '/p/') ? 'Instagram' : '@congelandia'.(str_contains($expected, 'congelandia_talca') ? '_talca' : '.talca');
            $response->assertSee('>'.$label.'</a>', false);
            if ($page === '/contacto') {
                expect(substr_count($response->getContent(), 'href="'.$expected.'"'))->toBe(2);
            }
        }
    }
})->with([
    'usuario' => ['congelandia.talca', 'https://www.instagram.com/congelandia.talca/'],
    'arroba' => [' @congelandia_talca ', 'https://www.instagram.com/congelandia_talca/'],
    'url' => ['https://www.instagram.com/congelandia.talca/', 'https://www.instagram.com/congelandia.talca/'],
    'url sin www y con parámetros' => ['http://instagram.com/congelandia.talca?igsh=123', 'https://www.instagram.com/congelandia.talca/'],
    'publicación' => ['https://instagram.com/p/ABC_123/', 'https://www.instagram.com/p/ABC_123/'],
    'vacío' => ['', null],
    'nulo' => [null, null],
    'texto arbitrario' => ['un usuario', null],
    'javascript' => ['javascript:alert(1)', null],
    'protocolo relativo' => ['//instagram.com/usuario', null],
    'dominio falso' => ['https://instagram.com.ejemplo.com/usuario', null],
    'credenciales' => ['https://instagram.com@ejemplo.com/usuario', null],
    'puerto' => ['https://instagram.com:444/usuario', null],
    'sin perfil' => ['https://instagram.com/', null],
    'ruta insegura' => ['https://instagram.com/../usuario', null],
]);
