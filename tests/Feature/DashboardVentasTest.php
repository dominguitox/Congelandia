<?php

use App\Models\Salida;
use App\Models\TipoSalida;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->withoutVite();
    $this->usuario = User::create([
        'nombre' => 'Cajero de prueba',
        'email' => 'dashboard@test.cl',
        'contrasena' => bcrypt('secreto'),
        'rol' => 'Cajero',
        'activo' => true,
    ]);
    $this->actingAs($this->usuario);
});

test('las ventas recientes se consultan en páginas de diez y mantienen el orden', function () {
    $tipo = TipoSalida::create(['nombre' => 'Venta']);
    $ventas = collect(range(1, 23))->map(fn ($numero) => Salida::create([
        'fecha' => now()->startOfDay(),
        'idTipo' => $tipo->idTipo,
        'idUsuario' => $this->usuario->idUsuario,
        'totalSalida' => $numero * 100,
    ]));
    $ids = $ventas->pluck('idSalida')->reverse()->values()->all();

    $this->get(route('dashboard.index'))->assertOk()
        ->assertViewHas('salidasRecientes', fn ($pagina) => $pagina->pluck('idSalida')->all() === array_slice($ids, 0, 10))
        ->assertSee('Mostrando 1–10 de 23 ventas')
        ->assertSee('Ventas anteriores')
        ->assertDontSee('Ventas más recientes');

    $this->get(route('dashboard.index', ['pagina_ventas' => 2]))->assertOk()
        ->assertViewHas('salidasRecientes', fn ($pagina) => $pagina->pluck('idSalida')->all() === array_slice($ids, 10, 10))
        ->assertSee('Mostrando 11–20 de 23 ventas')
        ->assertSee('Ventas más recientes')
        ->assertSee('Ventas anteriores');

    $this->get(route('dashboard.index', ['pagina_ventas' => 3]))->assertOk()
        ->assertViewHas('salidasRecientes', fn ($pagina) => $pagina->pluck('idSalida')->all() === array_slice($ids, 20))
        ->assertSee('Mostrando 21–23 de 23 ventas')
        ->assertDontSee('Ventas anteriores');
});

test('una lista vacía o con diez ventas no muestra controles de paginación', function () {
    $this->get(route('dashboard.index'))->assertOk()
        ->assertSee('No existen ventas registradas.')
        ->assertDontSee('Ventas anteriores');

    $tipo = TipoSalida::create(['nombre' => 'Venta']);
    foreach (range(1, 10) as $numero) {
        Salida::create([
            'fecha' => now(),
            'idTipo' => $tipo->idTipo,
            'idUsuario' => $this->usuario->idUsuario,
            'totalSalida' => $numero * 100,
        ]);
    }

    $this->get(route('dashboard.index'))->assertOk()
        ->assertViewHas('salidasRecientes', fn ($pagina) => $pagina->count() === 10)
        ->assertDontSee('Ventas anteriores');
});

test('el resumen y el listado comparten corte y excluyen mermas y ventas eliminadas', function () {
    $this->travelTo(\Carbon\Carbon::parse('2026-11-29 14:30:00', config('app.timezone')));
    $venta = TipoSalida::create(['nombre' => 'Venta']);
    $merma = TipoSalida::create(['nombre' => 'Merma por Daño']);
    foreach (range(1, 52) as $numero) {
        Salida::create(['fecha' => now()->subMinute(), 'idTipo' => $venta->idTipo, 'idUsuario' => $this->usuario->idUsuario, 'totalSalida' => 100]);
    }
    foreach ([
        [now(), $merma->idTipo],
        [now()->subDay(), $venta->idTipo],
        [now()->addMinute(), $venta->idTipo],
    ] as [$fecha, $tipo]) {
        Salida::create(['fecha' => $fecha, 'idTipo' => $tipo, 'idUsuario' => $this->usuario->idUsuario, 'totalSalida' => 900]);
    }
    Salida::create(['fecha' => now(), 'idTipo' => $venta->idTipo, 'idUsuario' => $this->usuario->idUsuario, 'totalSalida' => 900])->delete();

    $this->get(route('dashboard.index'))->assertOk()
        ->assertViewHas('ordenesHoy', 52)->assertViewHas('totalVentasHoy', 5200)
        ->assertSee('Ventas de hoy')->assertSee('Importe vendido hoy');
    $url = route('dashboard.ventas', ['corte' => now()->format('Y-m-d H:i:s')]);
    $this->get($url)->assertOk()->assertViewHas('ventas', fn ($p) => $p->total() === 52 && $p->count() === 50)
        ->assertSee('Ventas registradas: 52')->assertSee('no necesariamente el dinero cobrado');
    $this->get($url.'&page=2')->assertOk()->assertViewHas('ventas', fn ($p) => $p->count() === 2);
});

test('el detalle diario es accesible a ambos roles y requiere autenticación', function () {
    $corte = now()->format('Y-m-d H:i:s');
    $this->get(route('dashboard.ventas', ['corte' => $corte]))->assertOk()
        ->assertSee('No hay ventas registradas este día');
    $this->usuario->update(['rol' => 'Administrador']);
    $this->get(route('dashboard.ventas', ['corte' => $corte]))->assertOk();
    auth()->logout();
    $this->get(route('dashboard.ventas', ['corte' => $corte]))->assertRedirect(route('login'));
});
