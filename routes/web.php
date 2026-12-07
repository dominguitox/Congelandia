<?php

use App\Http\Controllers\HistorialController;
use App\Http\Controllers\AjustesController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProductoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReporteController;

use App\Http\Controllers\UserController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\PromocionController;

use App\Http\Controllers\Auth\Login;
use App\Http\Controllers\Auth\Logout;



// =========================================================
// SITIO PÚBLICO
// =========================================================

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])
    ->name('public.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots'])
    ->name('public.robots');

Route::get('/offline', [\App\Http\Controllers\PwaController::class, 'index'])->name('offline.index');
Route::get('/offline-sw.js', [\App\Http\Controllers\PwaController::class, 'worker']);

Route::get(
    '/',
    [PublicController::class, 'index']
)->name('public.index');

Route::get(
    '/catalogo',
    [PublicController::class, 'catalogo']
)->name('public.catalogo');

Route::get(
    '/contacto',
    [PublicController::class, 'contacto']
)->name('public.contacto');


// =========================================================
// RUTAS DE ACCESO
// =========================================================

Route::view(
    '/login',
    'auth.login'
)
    ->middleware('guest')
    ->name('login');

Route::post(
    '/login',
    Login::class
)
    ->middleware('guest');


// =========================================================
// RUTAS DEL SISTEMA
// =========================================================

Route::middleware('auth')->group(function () {

    Route::get('/version-actual', function () {
        $version = \App\Models\Version::actual();
        return response()->json(['numero' => $version?->novedadesParaCliente() ? $version->numero : null])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    })->name('version.actual');

    Route::get('/offline/datos', [\App\Http\Controllers\OfflineController::class, 'datos'])->name('offline.datos');
    Route::get('/offline/sesion', [\App\Http\Controllers\OfflineController::class, 'sesion'])->name('offline.sesion');
    Route::post('/offline/sincronizar', [\App\Http\Controllers\OfflineController::class, 'sincronizar'])->name('offline.sync');

    Route::get('/ajustes', [AjustesController::class, 'index'])
        ->middleware('role:Administrador')->name('ajustes.index');
    Route::put('/ajustes', [AjustesController::class, 'update'])
        ->middleware('role:Administrador')->name('ajustes.update');
    Route::put('/ajustes/catalogo', [AjustesController::class, 'updateCatalogo'])
        ->middleware('role:Administrador')->name('ajustes.catalogo.update');


    // =====================================================
    // INFORMACIÓN DE VERSIÓN
    // =====================================================

    Route::get(
        '/version-info',
        [PublicController::class, 'versionInfo']
    );


    // =====================================================
    // DASHBOARD
    // =====================================================

    Route::get(
        '/admin',
        [DashboardController::class, 'index']
    )->name('dashboard.alias');

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard.index');

    Route::get('/dashboard/ventas', [DashboardController::class, 'ventas'])
        ->name('dashboard.ventas');


    // =====================================================
    // REPORTES
    // =====================================================

    Route::get(
        '/reportes',
        [ReporteController::class, 'index']
    )->middleware('role:Administrador')->name('reportes.index');

    Route::post('/reportes/solicitudes', [ReporteController::class, 'prepararSolicitud'])
        ->middleware('role:Administrador')->name('reportes.solicitudes');


    // =====================================================
    // INVENTARIO
    // =====================================================

    Route::get(
        '/inventario',
        [ProductoController::class, 'listarProductos']
    )->name('inventario.index');
    /*
    No se implementó, guardar por si acaso
        Route::get(
            '/inventario/{codigo}',
            [ProductoController::class, 'show']
        )->name('inventario.show');
    */
    Route::put(
        '/productos/{codigo}',
        [ProductoController::class, 'editarProducto']
    )->middleware('role:Administrador')->name('inventario.editarProducto');

    Route::post(
        '/inventario/ingresos',
        [ProductoController::class, 'registrarIngreso']
    )->name('inventario.ingresos.store');

    Route::post(
        '/inventario/salidas',
        [ProductoController::class, 'registrarSalida']
    )->name('inventario.salidas.store');


    // =====================================================
    // POS
    // =====================================================

    Route::get(
        '/pos',
        [PosController::class, 'index']
    )->name('pos.index');

    Route::post(
        '/venta/registrar',
        [PosController::class, 'registrarVenta']
    )->name('venta.registrar');


    // =====================================================
    // HISTORIAL
    // =====================================================

    Route::get(
        '/historial',
        [HistorialController::class, 'index']
    )->name('historial.index');


    // =====================================================
    // CATEGORÍAS
    // =====================================================

    Route::get(
        '/categorias',
        [CategoriaController::class, 'index']
    )->middleware('role:Administrador')->name('categorias.index');

    Route::post(
        '/categorias',
        [CategoriaController::class, 'store']
    )->middleware('role:Administrador')->name('categorias.store');

    Route::put(
        '/categorias/{idCategoria}',
        [CategoriaController::class, 'update']
    )->middleware('role:Administrador')->name('categorias.update');

    Route::delete(
        '/categorias/{idCategoria}',
        [CategoriaController::class, 'destroy']
    )->middleware('role:Administrador')->name('categorias.destroy');


    // =====================================================
    // CLIENTES
    // =====================================================

    Route::get(
        '/clientes',
        [ClienteController::class, 'index']
    )->name('clientes.index');

    Route::post(
        '/clientes',
        [ClienteController::class, 'store']
    )->name('clientes.store');

    Route::get(
        '/clientes/{rutCliente}/historial',
        [ClienteController::class, 'historial']
    )->name('clientes.historial');

    Route::post(
        '/clientes/venta/{idSalida}/pago',
        [ClienteController::class, 'registrarPago']
    )->name('clientes.registrarPago');

    Route::put(
        '/clientes/{rutCliente}',
        [ClienteController::class, 'update']
    )->name('clientes.update');

    Route::delete(
        '/clientes/{rutCliente}',
        [ClienteController::class, 'destroy']
    )->name('clientes.destroy');


    // =====================================================
    // PROVEEDORES
    // =====================================================

    Route::get(
        '/proveedores',
        [ProveedorController::class, 'listarProveedores']
    )->middleware('role:Administrador')->name('proveedores.index');

    Route::post(
        '/proveedores',
        [ProveedorController::class, 'store']
    )->middleware('role:Administrador')->name('proveedores.store');

    Route::put(
        '/proveedores/{idProveedor}',
        [ProveedorController::class, 'update']
    )->middleware('role:Administrador')->name('proveedores.update');

    Route::delete(
        '/proveedores/{idProveedor}',
        [ProveedorController::class, 'destroy']
    )->middleware('role:Administrador')->name('proveedores.destroy');

    // =====================================================
    // USUARIOS
    // =====================================================

    Route::get(
        '/usuarios',
        [UserController::class, 'index']
    )->middleware('role:Administrador')->name('usuarios.index');

    Route::post(
        '/usuarios',
        [UserController::class, 'store']
    )->middleware('role:Administrador')->name('usuarios.store');

    Route::patch('/usuarios/{idUsuario}/estado', [UserController::class, 'estado'])
        ->whereNumber('idUsuario')->middleware('role:Administrador')->name('usuarios.estado');

    Route::get('/acciones', [\App\Http\Controllers\RegistroAccionController::class, 'index'])
        ->middleware('role:Administrador')->name('acciones.index');


    // =====================================================
    // CIERRE DE SESIÓN
    // =====================================================

    Route::post(
        '/logout',
        Logout::class
    )->name('logout');

});


// =========================================================
// RUTAS ADMINISTRADOR
// =========================================================

Route::middleware([
    'auth',
    'role:Administrador'
])->group(function () {

    Route::post(
        '/ofertas',
        [PromocionController::class, 'store']
    )->name('ofertas.store');

    Route::put(
        '/ofertas/{idPromocion}',
        [PromocionController::class, 'update']
    )->name('ofertas.update');

    Route::patch(
        '/ofertas/{idPromocion}/estado',
        [PromocionController::class, 'toggle']
    )->name('ofertas.toggle');

    Route::delete(
        '/ofertas/{idPromocion}',
        [PromocionController::class, 'destroy']
    )->name('ofertas.destroy');

    Route::post(
        '/productos/guardar',
        [ProductoController::class, 'crearProducto']
    )->name('productos.crearProducto');

    Route::post(
        '/productos/codigo-interno',
        [ProductoController::class, 'generarCodigoInterno']
    )->name('productos.generarCodigoInterno');

});
