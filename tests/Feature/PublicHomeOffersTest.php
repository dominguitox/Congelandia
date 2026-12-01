<?php

use App\Models\ImagenProducto;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Promocion;
use Illuminate\Support\Facades\Artisan;

test('la portada integra las ofertas vigentes en una sola grilla de productos', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();

    $crearProducto = function (string $codigo, string $nombre, ?float $descuento = null, bool $vigente = true): void {
        Producto::create(['codigo' => $codigo, 'nombre' => $nombre]);
        ListaPrecio::create(['codigoProducto' => $codigo, 'precioVenta' => 4990, 'fechaInicio' => now()->subDay()]);

        if ($descuento === null) {
            return;
        }

        Promocion::create([
            'codigoProducto' => $codigo,
            'porcentajeDescuento' => $descuento,
            'fechaInicio' => $vigente ? now()->subDay() : now()->subDays(4),
            'fechaFin' => $vigente ? now()->addDay() : now()->subDay(),
            'activa' => true,
        ]);
    };

    $crearProducto('OFERTA-10', 'Oferta 10', 10);
    $crearProducto('OFERTA-35', 'Oferta 35', 35);
    $crearProducto('OFERTA-20', 'Oferta 20', 20);
    $crearProducto('SIN-OFERTA', 'Producto sin oferta');
    $crearProducto('VENCIDA-90', 'Oferta vencida', 90, false);

    $this->get(route('public.index'))
        ->assertOk()
        ->assertViewHas('productos', fn ($productos) => $productos->pluck('codigo')->all() === ['OFERTA-35', 'OFERTA-20', 'OFERTA-10', 'VENCIDA-90', 'SIN-OFERTA'])
        ->assertSeeTextInOrder(['Productos del catálogo', 'Oferta -35%', 'Oferta 35', 'Antes', '$4.990', 'Ahora', '$3.244', 'Oferta 20', 'Oferta 10'])
        ->assertDontSeeText('Ofertas vigentes')
        ->assertDontSeeText('-90%');
});

test('el catálogo usa la última oferta vigente y ordena por el precio final', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();

    foreach (['PROMO' => 5000, 'NORMAL' => 4800, 'GRATIS' => 2000] as $codigo => $precio) {
        Producto::create(['codigo' => $codigo, 'nombre' => $codigo]);
        ListaPrecio::create(['codigoProducto' => $codigo, 'precioVenta' => $precio, 'fechaInicio' => now()->subDays(4)]);
    }
    ListaPrecio::create(['codigoProducto' => 'PROMO', 'precioVenta' => 9000, 'fechaInicio' => now()->addDay()]);

    foreach ([['PROMO', 30, 3], ['PROMO', 12.5, 2], ['GRATIS', 100, 1]] as [$codigo, $descuento, $dias]) {
        Promocion::create([
            'codigoProducto' => $codigo,
            'porcentajeDescuento' => $descuento,
            'fechaInicio' => now()->subDays($dias),
            'fechaFin' => now()->addDay(),
            'activa' => true,
        ]);
    }

    $this->get('/catalogo?orden=precio-asc')
        ->assertOk()
        ->assertViewHas('productos', fn ($productos) => $productos->pluck('codigo')->all() === ['GRATIS', 'PROMO', 'NORMAL'])
        ->assertSeeTextInOrder(['Oferta -100%', 'GRATIS', 'Antes', '$2.000', 'Ahora', '$0', 'Oferta -12,5%', 'PROMO', 'Antes', '$5.000', 'Ahora', '$4.375', 'NORMAL', '$4.800'])
        ->assertDontSeeText('Oferta -30%')
        ->assertDontSeeText('$9.000');
});

test('la portada sin ofertas no reserva espacio para promociones ni fotos inexistentes', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config(['public.contacto.whatsapp' => '56912345678']);

    Producto::create(['codigo' => 'P-01', 'nombre' => 'Producto de prueba']);

    $this->get(route('public.index'))
        ->assertOk()
        ->assertSee('Ver catálogo')
        ->assertSee('Pedir por WhatsApp')
        ->assertSee('Producto de prueba')
        ->assertSee('https://wa.me/56912345678?text=' . urlencode('Hola Congelandia, quiero consultar por Producto de prueba (P-01).'), false)
        ->assertDontSee('Ofertas vigentes')
        ->assertDontSee('100%')
        ->assertDontSee('Foto próximamente')
        ->assertDontSee('class="pub-product__media"', false);
});

test('la portada muestra enlaces configurados y las fotos de producto disponibles', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config([
        'public.contacto.instagram' => 'congelandia.talca',
        'public.contacto.maps_url' => 'https://maps.app.goo.gl/kkpGkEsVT4KUmj5J7',
    ]);

    Producto::create(['codigo' => 'FOTO-01', 'nombre' => 'Empanadas de queso']);
    ImagenProducto::create([
        'codigoProducto' => 'FOTO-01',
        'rutaImagen' => 'images/productos/1791667600_empanadas.jpg',
        'alt' => 'Envase de empanadas de queso',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Ver ubicación')
        ->assertSee('href="https://maps.app.goo.gl/kkpGkEsVT4KUmj5J7"', false)
        ->assertSee('Visitar Instagram')
        ->assertSee('href="https://www.instagram.com/congelandia.talca/"', false)
        ->assertSee('images/productos/1791667600_empanadas.jpg')
        ->assertSee('alt="Envase de empanadas de queso"', false);
});

test('inicio y catálogo exponen la misma consulta con un enlace directo de respaldo', function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    config(['public.contacto.whatsapp' => '56912345678']);
    Producto::create(['codigo' => 'P-01', 'nombre' => 'Producto de prueba']);

    foreach (['/', '/catalogo'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSeeInOrder(['aria-label="Ver ubicación"', 'data-consulta-abrir', 'data-consulta-agregar'], false)
            ->assertSee('aria-controls="pub-consulta"', false)
            ->assertSee('<dialog class="pub-consulta" id="pub-consulta"', false)
            ->assertSee('data-consulta-directa', false);
    }
});
