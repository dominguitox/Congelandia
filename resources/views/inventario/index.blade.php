@extends('layouts.app')

@section('title', 'Inventario')

@push('css')
    @vite(['resources/css/inventario.css'])
@endpush

@section('content')

@php
    $listaProductos = collect($productos);
    $totalProductos = $listaProductos->count();
    $productosSinStock = $listaProductos->where('stock', 0)->count();
    $productosBajoStock = $listaProductos->where('stock', '>', 0)->where('stock', '<', 10)->count();
@endphp

<div class="page" data-modal-error="{{ old('_modal') }}">

    {{-- =====================================================
         ENCABEZADO
    ====================================================== --}}

    <div class="page-header">

        <div class="page-title">

            <h1>Inventario</h1>

            <p>Controla productos, stock, ingresos y mermas</p>

        </div>

        <div class="page-actions">

            <button type="button" class="btn-solid" data-bs-toggle="modal" data-bs-target="#modalCrearProducto">
                <span>+</span> Añadir Producto
            </button>

            <button type="button" id="ofertas"
                class="btn-outline inventario-ofertas-trigger {{ $ofertasActivas->isNotEmpty() ? 'inventario-ofertas-trigger--active' : '' }}"
                data-bs-toggle="modal" data-bs-target="#modalOfertas" aria-controls="modalOfertas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20.59 13.41 13.42 20.6a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/>
                    <path d="M7 7h.01"/>
                </svg>
                Ofertas vigentes
                <span class="inventario-ofertas-contador">{{ $ofertasActivas->count() }}</span>
            </button>

            @if (auth()->user()->rol === 'Administrador')
                <button type="button" id="gestionar-ofertas" class="btn-outline" data-bs-toggle="modal" data-bs-target="#modalGestionOfertas">
                    Gestionar ofertas
                </button>
            @endif

            <button type="button" class="btn-outline" data-bs-toggle="modal" data-bs-target="#modalRegistrarIngreso">
                Registrar ingreso
            </button>

            <button type="button" class="btn-outline" data-bs-toggle="modal" data-bs-target="#modalRegistrarSalida">
                Registrar salida o merma
            </button>

        </div>

    </div>


    {{-- =====================================================
         TARJETAS DE RESUMEN
    ====================================================== --}}

    <div class="stats-grid">

        <div class="stat-tile">
            <div class="stat-tile-info">
                <span>Total de Productos</span>
                <strong>{{ $totalProductos }}</strong>
            </div>
            <div class="card-icon proveedores-icon">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m21 8-9-5-9 5 9 5 9-5Z"/>
                    <path d="M3 8v8l9 5 9-5V8"/>
                    <path d="M12 13v8"/>
                </svg>
            </div>
        </div>

        <div class="stat-tile">
            <div class="stat-tile-info">
                <span>Sin Stock</span>
                <strong>{{ $productosSinStock }}</strong>
            </div>
            <div class="card-icon alerta-icon">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3 2.5 20h19L12 3Z"/>
                    <path d="M12 9v5"/>
                    <path d="M12 17h.01"/>
                </svg>
            </div>
        </div>

        <div class="stat-tile">
            <div class="stat-tile-info">
                <span>Bajo Stock</span>
                <strong>{{ $productosBajoStock }}</strong>
            </div>
            <div class="card-icon warning">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3 2.5 20h19L12 3Z"/>
                    <path d="M12 9v5"/>
                    <path d="M12 17h.01"/>
                </svg>
            </div>
        </div>

        <button type="button" class="stat-tile stat-tile--link inventario-valor-abrir" id="abrirValorInventario" aria-haspopup="dialog" aria-controls="detalleValorInventario">
            <span class="stat-tile-info">
                <span>Valor potencial de venta</span>
                <strong>${{ number_format($valorInventario['totalCentavos'] / 100, 2, ',', '.') }}</strong>
            </span>
            <span class="card-icon stat-icon-ingreso">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 1v22"/>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </span>
        </button>

    </div>

    <dialog id="detalleValorInventario" aria-labelledby="tituloValorInventario">
        <div class="inventario-valor-cabecera">
            <h1 id="tituloValorInventario">Valor del inventario</h1>
            <form method="dialog"><button type="submit" class="inventario-valor-cerrar" aria-label="Cerrar" autofocus>&times;</button></form>
        </div>
        <div class="inventario-valor-contenido">
            <dl class="inventario-valor-resumen">
                <div><dt>Valor potencial de venta</dt><dd>${{ number_format($valorInventario['totalCentavos'] / 100, 2, ',', '.') }}</dd></div>
                <div><dt>Valor de compra</dt><dd>No disponible</dd></div>
            </dl>
            @if ($valorInventario['excluidos'])
                <p>{{ $valorInventario['excluidos'] }} producto(s) excluido(s) de la venta por stock o precio no válido o no disponible.</p>
            @endif
        </div>
    </dialog>


    {{-- =====================================================
         SECCION INVENTARIO
    ====================================================== --}}

    <div class="panel inventario-panel">

        <div class="panel-head">
            <div>
                <h3>Productos registrados</h3>
                @if($stockAlerta)
                    <p>Stock inferior a 10: {{ $productosPagina->total() }} productos. <a href="{{ route('inventario.index', ['buscar' => $buscar, 'orden' => $orden, 'direccion' => $direccion]) }}">Quitar filtro</a></p>
                @else
                    <p>Lista completa del catálogo y su disponibilidad</p>
                @endif
            </div>
            <form method="GET" action="{{ route('inventario.index') }}" class="inventario-busqueda" role="search">
                <label for="buscarInventario">Buscar por nombre o código</label>
                <input class="form-control" type="search" id="buscarInventario" name="buscar" value="{{ $buscar }}" maxlength="100">
                <input type="hidden" name="orden" value="{{ $orden }}">
                <input type="hidden" name="direccion" value="{{ $direccion }}">
                @if($stockAlerta)<input type="hidden" name="stock" value="alerta">@endif
                <button type="submit" class="btn-outline">Buscar</button>
                @if ($buscar !== '')
                    <a href="{{ route('inventario.index', array_filter(['orden' => $orden, 'direccion' => $direccion, 'stock' => $stockAlerta ? 'alerta' : null])) }}">Limpiar búsqueda</a>
                @endif
            </form>
            <form method="GET" action="{{ route('inventario.index') }}" class="inventario-orden-compacto">
                <input type="hidden" name="buscar" value="{{ $buscar }}">
                @if($stockAlerta)<input type="hidden" name="stock" value="alerta">@endif
                <label for="inventarioOrdenCompacto">Ordenar por</label>
                <select id="inventarioOrdenCompacto" name="orden" class="form-select">
                    @foreach (['alerta' => 'Alerta', 'nombre' => 'Producto', 'categoria' => 'Categoría', 'proveedor' => 'Proveedor', 'costo' => 'Costo', 'precio' => 'Precio de venta', 'stock' => 'Stock'] as $columna => $etiqueta)
                        <option value="{{ $columna }}" @selected($orden === $columna)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <label for="inventarioDireccionCompacta">Dirección</label>
                <select id="inventarioDireccionCompacta" name="direccion" class="form-select">
                    <option value="asc" @selected($direccion === 'asc')>Ascendente</option>
                    <option value="desc" @selected($direccion === 'desc')>Descendente</option>
                </select>
                <button type="submit" class="btn-outline">Ordenar</button>
            </form>
        </div>

        <div class="panel-body panel-body--flush">

            <div class="data-table-wrap" role="region" aria-labelledby="inventarioTablaTitulo" tabindex="0">

                <table class="data-table inventario-tabla">
                    <caption id="inventarioTablaTitulo" class="visually-hidden">Productos del inventario</caption>
                    <colgroup>
                        <col class="inventario-col-alerta"><col class="inventario-col-nombre">
                        <col class="inventario-col-categoria"><col class="inventario-col-proveedor">
                        <col class="inventario-col-costo"><col class="inventario-col-precio">
                        <col class="inventario-col-stock"><col class="inventario-col-acciones">
                    </colgroup>
                    <thead>
                        <tr>
                            @foreach (['alerta' => 'Alerta', 'nombre' => 'Producto', 'categoria' => 'Categoría', 'proveedor' => 'Proveedor', 'costo' => 'Costo', 'precio' => 'Precio Venta', 'stock' => 'Stock'] as $columna => $etiqueta)
                                <th scope="col" @if($orden === $columna) aria-sort="{{ $direccion === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                    <form method="GET" action="{{ route('inventario.index') }}" class="inventario-orden-form">
                                        <input type="hidden" name="buscar" value="{{ $buscar }}">
                                        @if($stockAlerta)<input type="hidden" name="stock" value="alerta">@endif
                                        <input type="hidden" name="orden" value="{{ $columna }}">
                                        <input type="hidden" name="direccion" value="{{ $orden === $columna && $direccion === 'asc' ? 'desc' : 'asc' }}">
                                        <button type="submit" class="inventario-orden">{{ $etiqueta }} <span aria-hidden="true">{{ $orden === $columna ? ($direccion === 'asc' ? '↑' : '↓') : '↕' }}</span></button>
                                    </form>
                                </th>
                            @endforeach
                            <th scope="col" class="col-acciones">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($productosPagina as $producto)

                            <tr class="inventario-fila" data-nombre="{{ $producto->nombre }}" data-codigo="{{ $producto->codigo }}"
                                data-categoria="{{ $producto->categoria ?? 'Sin categoría' }}"
                                data-proveedor="{{ $producto->proveedor ?? 'Sin proveedor' }}"
                                data-costo="${{ number_format($producto->costo ?? 0, 0, ',', '.') }}"
                                data-precio="${{ number_format($producto->precio ?? 0, 0, ',', '.') }}"
                                data-stock="{{ number_format($producto->stock ?? 0, 0, ',', '.') }}"
                                data-alerta="{{ $producto->stock == 0 ? 'Sin Stock' : ($producto->stock < 10 ? 'Bajo Stock' : 'Stock OK') }}">
                                <td>
                                    @if($producto->stock == 0)
                                        <span class="pill pill--danger">Sin Stock</span>
                                    @elseif($producto->stock < 10)
                                        <span class="pill pill--warning">Bajo Stock</span>
                                    @else
                                        <span class="pill pill--success">Stock OK</span>
                                    @endif
                                </td>

                                <td>
                                    <button type="button" class="celda-principal inventario-producto-detalle" aria-haspopup="dialog" aria-controls="detalleProductoInventario" aria-label="Ver detalle de {{ $producto->nombre }} ({{ $producto->codigo }})">{{ $producto->nombre }}</button>
                                    <span class="celda-sub">{{ $producto->codigo }}</span>
                                    <span class="inventario-alerta-compacta">
                                        @if($producto->stock == 0)
                                            <span class="pill pill--danger">Sin Stock</span>
                                        @elseif($producto->stock < 10)
                                            <span class="pill pill--warning">Bajo Stock</span>
                                        @else
                                            <span class="pill pill--success">Stock OK</span>
                                        @endif
                                    </span>
                                </td>

                                <td>{{ $producto->categoria ?? 'Sin categoría' }}</td>

                                <td>{{ $producto->proveedor ?? 'Sin proveedor' }}</td>

                                <td class="col-acciones">${{ number_format($producto->costo ?? 0, 0, ',', '.') }}</td>

                                <td class="col-acciones">${{ number_format($producto->precio ?? 0, 0, ',', '.') }}</td>

                                <td class="text-center">{{ number_format($producto->stock ?? 0, 0, ',', '.') }}</td>

                                <td class="col-acciones">
                                    <div class="acciones">

                                        <button type="button" class="icon-btn icon-btn--success" title="Registrar ingreso"
                                            data-bs-toggle="modal" data-bs-target="#modalRegistrarIngreso"
                                            data-codigo="{{ $producto->codigo }}">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M12 5v14"/>
                                                <path d="M5 12h14"/>
                                            </svg>
                                        </button>

                                        <button type="button" class="icon-btn icon-btn--info" title="Editar producto"
                                            data-bs-toggle="modal" data-bs-target="#modalEditarProducto"
                                            data-codigo="{{ $producto->codigo }}"
                                            data-nombre="{{ $producto->nombre }}"
                                            data-categoria="{{ $producto->idCategoria }}"
                                            data-precio="{{ $producto->precioVenta }}"
                                            data-descripcion="{{ $producto->descripcion }}"
                                            data-update-url="{{ route('inventario.editarProducto', $producto->codigo) }}"
                                            onclick="editarProducto(this)">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                            </svg>
                                        </button>

                                        <button type="button" class="icon-btn icon-btn--danger" title="Borrar producto">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V4h8v2"/>
                                                <path d="M19 6l-1 14H6L5 6"/>
                                                <path d="M10 11v6"/>
                                                <path d="M14 11v6"/>
                                            </svg>
                                        </button>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div class="empty-icon">📦</div>
                                        @if ($buscar !== '')
                                            <strong>No hay productos que coincidan con la búsqueda</strong>
                                            <p>Prueba otro nombre o código, o limpia la búsqueda.</p>
                                        @elseif ($stockAlerta)
                                            <strong>No hay productos con stock inferior a 10</strong>
                                            <p>No hay alertas de stock con el criterio actual.</p>
                                        @else
                                            <strong>No hay productos registrados</strong>
                                            <p>Añade el primer producto al inventario.</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <dialog id="detalleProductoInventario" aria-labelledby="tituloDetalleProducto">
        <div class="inventario-valor-cabecera">
            <h1 id="tituloDetalleProducto">Detalle del producto</h1>
            <form method="dialog"><button type="submit" class="inventario-valor-cerrar" aria-label="Cerrar" autofocus>&times;</button></form>
        </div>
        <div class="inventario-valor-contenido">
            <dl class="inventario-valor-resumen inventario-producto-resumen">
                <div><dt>Producto</dt><dd data-detalle-producto="nombre"></dd></div>
                <div><dt>Código</dt><dd data-detalle-producto="codigo"></dd></div>
                <div><dt>Alerta</dt><dd data-detalle-producto="alerta"></dd></div>
                <div><dt>Categoría</dt><dd data-detalle-producto="categoria"></dd></div>
                <div><dt>Proveedor</dt><dd data-detalle-producto="proveedor"></dd></div>
                <div><dt>Costo</dt><dd data-detalle-producto="costo"></dd></div>
                <div><dt>Precio de venta</dt><dd data-detalle-producto="precio"></dd></div>
                <div><dt>Stock</dt><dd data-detalle-producto="stock"></dd></div>
            </dl>
        </div>
    </dialog>

    <div id="inventarioPaginacion">
        @if($productosPagina->hasPages())
        <div class="mt-3">
            {{ $productosPagina->onEachSide(2)->links('components.paginacion-tabla', ['nombre' => 'Páginas de productos del inventario', 'etiqueta' => 'productos']) }}
        </div>
        @endif
    </div>
    <p id="inventarioOrdenEstado" class="visually-hidden" role="status"></p>

</div>

{{-- Gestión de ofertas: solo Administrador puede cambiar precios/promociones. --}}
@if (auth()->user()->rol === 'Administrador')
    <div class="modal fade" id="modalGestionOfertas" tabindex="-1" aria-labelledby="modalGestionOfertasTitulo" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <div>
                        <h5 class="modal-title" id="modalGestionOfertasTitulo">Gestionar ofertas</h5>
                        <small>Programa descuentos y pausa ofertas sin borrar su historial.</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
                        <p class="inventario-ofertas-intro mb-0">No se permiten dos ofertas activas del mismo producto en períodos que se crucen.</p>
                        <button type="button" class="btn-solid" data-bs-toggle="modal" data-bs-target="#modalCrearOferta">Crear oferta</button>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success" role="status">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">Revisa los campos marcados antes de guardar.</div>
                    @endif

                    @if ($ofertas->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead><tr><th>Producto</th><th>Descuento</th><th>Vigencia</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                                <tbody>
                                    @foreach ($ofertas as $oferta)
                                        @php
                                            $inicioOferta = \Carbon\Carbon::parse($oferta->fechaInicio);
                                            $finOferta = \Carbon\Carbon::parse($oferta->fechaFin);
                                            $estadoOferta = ! $oferta->activa ? 'Pausada' : ($inicioOferta->isFuture() ? 'Programada' : ($finOferta->isPast() ? 'Vencida' : 'Vigente'));
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $oferta->producto?->nombre ?? 'Producto eliminado' }}</strong><small class="d-block text-muted">{{ $oferta->codigoProducto }}</small></td>
                                            <td>-{{ number_format($oferta->porcentajeDescuento, 2, ',', '.') }}%</td>
                                            <td>{{ $inicioOferta->format('d/m/Y H:i') }} – {{ $finOferta->format('d/m/Y H:i') }}</td>
                                            <td><span class="badge {{ $estadoOferta === 'Vigente' ? 'text-bg-success' : ($estadoOferta === 'Pausada' ? 'text-bg-secondary' : 'text-bg-warning') }}">{{ $estadoOferta }}</span></td>
                                            <td class="text-end text-nowrap">
                                                <button type="button" class="btn btn-sm btn-outline-primary js-editar-oferta"
                                                    data-bs-toggle="modal" data-bs-target="#modalEditarOferta"
                                                    data-id="{{ $oferta->idPromocion }}" data-update-url="{{ route('ofertas.update', $oferta->idPromocion) }}" data-codigo="{{ $oferta->codigoProducto }}"
                                                    data-descuento="{{ $oferta->porcentajeDescuento }}"
                                                    data-inicio="{{ $inicioOferta->format('Y-m-d\\TH:i') }}"
                                                    data-fin="{{ $finOferta->format('Y-m-d\\TH:i') }}">Editar</button>
                                                <form class="d-inline" method="POST" action="{{ route('ofertas.toggle', $oferta->idPromocion) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">{{ $oferta->activa ? 'Pausar' : 'Reactivar' }}</button>
                                                </form>
                                                <form class="d-inline js-eliminar-oferta" method="POST" action="{{ route('ofertas.destroy', $oferta->idPromocion) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-state"><strong>Aún no hay ofertas</strong><p>Crea una para programar el primer descuento.</p></div>
                    @endif
                </div>
                <div class="modal-footer"><button type="button" class="btn-soft" data-bs-dismiss="modal">Cerrar</button></div>
            </div>
        </div>
    </div>

    @foreach (['Crear' => 'store', 'Editar' => 'update'] as $tituloOferta => $accionOferta)
        <div class="modal fade" id="modal{{ $tituloOferta }}Oferta" tabindex="-1" aria-labelledby="modal{{ $tituloOferta }}OfertaTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="modal{{ $tituloOferta }}OfertaTitulo">{{ $tituloOferta }} oferta</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form method="POST" action="{{ $accionOferta === 'store' ? route('ofertas.store') : (old('ofertaId') ? route('ofertas.update', old('ofertaId')) : '#') }}" id="form{{ $tituloOferta }}Oferta">
                        @csrf
                        @if ($accionOferta === 'update') @method('PUT') @endif
                        <input type="hidden" name="_modal" value="modal{{ $tituloOferta }}Oferta">
                        @if ($accionOferta === 'update') <input type="hidden" name="ofertaId" id="editarOfertaId" value="{{ old('ofertaId') }}"> @endif
                        <div class="modal-body row g-3 mx-0">
                            <div class="col-12">
                                <label class="form-label" for="{{ strtolower($tituloOferta) }}OfertaProducto">Producto *</label>
                                <select class="form-select @error('codigoProducto') is-invalid @enderror" name="codigoProducto" id="{{ strtolower($tituloOferta) }}OfertaProducto" required>
                                    <option value="">Selecciona un producto</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->codigo }}" @selected(old('codigoProducto') === $producto->codigo)>{{ $producto->nombre }} ({{ $producto->codigo }})</option>
                                    @endforeach
                                </select>
                                @error('codigoProducto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="{{ strtolower($tituloOferta) }}OfertaDescuento">Descuento (%) *</label>
                                <input class="form-control @error('porcentajeDescuento') is-invalid @enderror" type="number" min="0.01" max="100" step="0.01" name="porcentajeDescuento" id="{{ strtolower($tituloOferta) }}OfertaDescuento" value="{{ old('porcentajeDescuento') }}" required>
                                @error('porcentajeDescuento') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ strtolower($tituloOferta) }}OfertaInicio">Inicio *</label>
                                <input class="form-control @error('fechaInicio') is-invalid @enderror" type="datetime-local" name="fechaInicio" id="{{ strtolower($tituloOferta) }}OfertaInicio" value="{{ old('fechaInicio') }}" required>
                                @error('fechaInicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="{{ strtolower($tituloOferta) }}OfertaFin">Término *</label>
                                <input class="form-control @error('fechaFin') is-invalid @enderror" type="datetime-local" name="fechaFin" id="{{ strtolower($tituloOferta) }}OfertaFin" value="{{ old('fechaFin') }}" required>
                                @error('fechaFin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn-soft" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-solid">Guardar oferta</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endif

{{-- Ofertas vigentes: destino del enlace #ofertas del dashboard --}}
<div class="modal fade" id="modalOfertas" tabindex="-1" aria-labelledby="modalOfertasTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalOfertasTitulo">Ofertas vigentes ({{ $ofertasActivas->count() }})</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                @if ($ofertasActivas->isNotEmpty())
                    <p class="inventario-ofertas-intro">Estas ofertas están activas en este momento. Revisa su descuento y fecha de término.</p>
                    <div class="inventario-ofertas-lista">
                        @foreach ($ofertasActivas as $oferta)
                            <div class="inventario-oferta">
                                <div>
                                    <strong>{{ $oferta->producto->nombre }}</strong>
                                    <span class="inventario-oferta-codigo">{{ $oferta->codigoProducto }}</span>
                                    @php($fechaFinOferta = \Carbon\Carbon::parse($oferta->fechaFin))
                                    <span class="inventario-oferta-vigencia">Vigente hasta {{ $fechaFinOferta->format('d/m/Y') }}@if($fechaFinOferta->format('H:i') !== '23:59') a las {{ $fechaFinOferta->format('H:i') }}@endif</span>
                                </div>
                                <span class="inventario-oferta-descuento">-{{ number_format($oferta->porcentajeDescuento, 2, ',', '.') }}%</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <strong>No hay ofertas vigentes</strong>
                        <p>Cuando una promoción esté activa, aparecerá aquí.</p>
                    </div>
                @endif
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-soft" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>


{{-- =====================================================
     MODAL CREAR PRODUCTO
====================================================== --}}

<div class="modal fade" id="modalCrearProducto" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalLabel">Registrar Nuevo Producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('productos.crearProducto') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_modal" value="modalCrearProducto">
                <div class="modal-body">
                    @if ($errors->any() && old('_modal') === 'modalCrearProducto')
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <h6 class="text-primary fw-bold mb-3">Datos del Catálogo</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="codigo" class="form-label">Código de Barras *</label>
                            <div class="d-flex align-items-start gap-2">
                                <div class="input-group flex-grow-1">
                                    <input type="text" class="form-control" name="codigo" id="codigo" placeholder="Haz clic aquí para escanear" required autocomplete="off" aria-describedby="codigoEstado" value="{{ old('_modal') === 'modalCrearProducto' ? old('codigo') : '' }}">
                                    <button class="btn btn-primary fw-bold" type="button" id="btnEscanear">Escanear</button>
                                </div>
                                <button class="btn btn-outline-primary fw-bold flex-shrink-0" type="button" id="btnGenerarCodigo"
                                    data-generar-url="{{ route('productos.generarCodigoInterno') }}"
                                    aria-label="Generar código interno EAN-13 de 13 dígitos" aria-describedby="codigoEstado">Generar</button>
                            </div>
                            <div class="form-text" id="codigoEstado" role="status" aria-live="polite"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" placeholder="Ej. Hamburguesa de Res" required value="{{ old('_modal') === 'modalCrearProducto' ? old('nombre') : '' }}">
                        </div>

                        <div class="col-md-4">
                            <x-relacion-inventario id="idCategoria" field="idCategoria" name-field="nuevaCategoria"
                                label="Categoría" none-label="Sin categoría" new-label="Crear nueva categoría…"
                                new-name-label="Nombre de la nueva categoría" :items="$categorias" modal="modalCrearProducto" />
                        </div>

                        <div class="col-md-4">
                            <label for="precioVenta" class="form-label">Precio de Venta ($) *</label>
                            <input type="number" step="0.01" class="form-control" name="precioVenta" id="precioVenta" required value="{{ old('_modal') === 'modalCrearProducto' ? old('precioVenta') : '' }}">
                        </div>

                        <div class="col-md-4">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <input type="text" class="form-control" name="descripcion" id="descripcion" value="{{ old('_modal') === 'modalCrearProducto' ? old('descripcion') : '' }}">
                        </div>

                        <div class="col-12">
                            <label for="imagen" class="form-label">Imagen del Producto</label>
                            <input class="form-control" type="file" id="imagen" name="imagen" accept="image/*">
                        </div>
                    </div>

                    <hr>

                    <div class="d-grid gap-2 mb-3">
                        <button class="btn btn-outline-secondary text-start" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseAbastecimiento" aria-expanded="{{ old('_modal') === 'modalCrearProducto' && old('stockInicial', 0) > 0 ? 'true' : 'false' }}" aria-controls="collapseAbastecimiento">
                            + Añadir Abastecimiento Inicial (Opcional)
                        </button>
                    </div>

                    <div class="collapse {{ old('_modal') === 'modalCrearProducto' && old('stockInicial', 0) > 0 ? 'show' : '' }}" id="collapseAbastecimiento">
                        <div class="card card-body border-secondary mb-3">
                            <h6 class="text-primary fw-bold mb-3">Datos de Abastecimiento</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <x-relacion-inventario id="idProveedor" field="idProveedor" name-field="nuevoProveedor"
                                        label="Proveedor" none-label="Sin proveedor" new-label="Crear nuevo proveedor…"
                                        new-name-label="Nombre del nuevo proveedor" :items="$proveedores" modal="modalCrearProducto" stock-input="stockInicial" />
                                </div>
                                <div class="col-md-6">
                                    <label for="stockInicial" class="form-label">Stock Inicial</label>
                                    <input type="number" class="form-control" name="stockInicial" id="stockInicial" min="0" value="{{ old('_modal') === 'modalCrearProducto' ? old('stockInicial') : '0' }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="precioCompra" class="form-label">Costo de Compra (Lote) ($)</label>
                                    <input type="number" step="0.01" class="form-control" name="precioCompra" id="precioCompra" value="{{ old('_modal') === 'modalCrearProducto' ? old('precioCompra') : '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-solid">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- =====================================================
     MODAL EDITAR PRODUCTO
====================================================== --}}

<div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-labelledby="modalLabelEditar" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalLabelEditar">Editar Producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="" method="POST" id="formEditarProducto" data-old-action="{{ old('_modal') === 'modalEditarProducto' && old('codigo') ? route('inventario.editarProducto', old('codigo')) : '' }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_modal" value="modalEditarProducto">
                @method('PUT')
                <div class="modal-body">
                    @if ($errors->any() && old('_modal') === 'modalEditarProducto')
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <h6 class="text-primary fw-bold mb-3">Datos del Catálogo</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="edit_codigo" class="form-label">Código de Barras *</label>
                            <input type="text" class="form-control bg-light" name="codigo" id="edit_codigo" readonly required value="{{ old('_modal') === 'modalEditarProducto' ? old('codigo') : '' }}">
                        </div>

                        <div class="col-md-7">
                            <label for="edit_nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" class="form-control" name="nombre" id="edit_nombre" required value="{{ old('_modal') === 'modalEditarProducto' ? old('nombre') : '' }}">
                        </div>

                        <div class="col-md-4">
                            <x-relacion-inventario id="edit_idCategoria" field="idCategoria" name-field="nuevaCategoria"
                                label="Categoría" none-label="Sin categoría" new-label="Crear nueva categoría…"
                                new-name-label="Nombre de la nueva categoría" :items="$categorias" modal="modalEditarProducto" />
                        </div>

                        <div class="col-md-4">
                            <label for="edit_precioVenta" class="form-label">Precio de Venta ($) *</label>
                            <input type="number" step="0.01" class="form-control" name="precioVenta" id="edit_precioVenta" required value="{{ old('_modal') === 'modalEditarProducto' ? old('precioVenta') : '' }}">
                        </div>

                        <div class="col-md-4">
                            <label for="edit_descripcion" class="form-label">Descripción</label>
                            <input type="text" class="form-control" name="descripcion" id="edit_descripcion" value="{{ old('_modal') === 'modalEditarProducto' ? old('descripcion') : '' }}">
                        </div>

                        <div class="col-md-12">
                            <label for="edit_imagen" class="form-label">Actualizar Imagen (Opcional)</label>
                            <input type="file" class="form-control" name="imagen" id="edit_imagen" accept="image/*">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-solid">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- =====================================================
     MODAL REGISTRAR INGRESO
====================================================== --}}

<div class="modal fade" id="modalRegistrarIngreso" tabindex="-1" aria-labelledby="modalLabelIngreso" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalLabelIngreso">Registrar Ingreso de Productos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('inventario.ingresos.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_modal" value="modalRegistrarIngreso">
                <div class="modal-body">
                    <h6 class="text-primary fw-bold mb-3">Datos de abastecimiento</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="ingreso_codigoProducto" class="form-label">Producto *</label>
                            <select class="form-select @error('codigoProducto') is-invalid @enderror" name="codigoProducto" id="ingreso_codigoProducto" required>
                                <option value="">Seleccione producto...</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->codigo }}" @selected(old('codigoProducto') === $producto->codigo)>{{ $producto->nombre }} ({{ $producto->codigo }})</option>
                                @endforeach
                            </select>
                            @error('codigoProducto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <x-relacion-inventario id="ingreso_idProveedor" field="idProveedor" name-field="nuevoProveedor"
                                label="Proveedor" none-label="Sin proveedor" new-label="Crear nuevo proveedor…"
                                new-name-label="Nombre del nuevo proveedor" :items="$proveedores" modal="modalRegistrarIngreso"
                                :can-create="auth()->user()->tieneRol('Administrador')" />
                        </div>
                        <div class="col-md-6">
                            <label for="ingreso_cantidad" class="form-label">Cantidad *</label>
                            <input type="number" class="form-control @error('cantidad') is-invalid @enderror" name="cantidad" id="ingreso_cantidad" value="{{ old('cantidad') }}" min="1" step="1" required>
                            @error('cantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="ingreso_precioCompra" class="form-label">Costo unitario ($) *</label>
                            <input type="number" step="0.01" min="0" class="form-control @error('precioCompra') is-invalid @enderror" name="precioCompra" id="ingreso_precioCompra" value="{{ old('precioCompra') }}" required>
                            @error('precioCompra') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-solid">Registrar ingreso</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- =====================================================
     MODAL REGISTRAR SALIDA / MERMA
====================================================== --}}

<div class="modal fade" id="modalRegistrarSalida" tabindex="-1" aria-labelledby="modalLabelSalida" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalLabelSalida">Registrar salida por merma</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('inventario.salidas.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_modal" value="modalRegistrarSalida">
                <div class="modal-body">
                    <h6 class="text-primary fw-bold mb-3">Datos de la salida por merma</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="salida_codigoProducto" class="form-label">Producto *</label>
                            <select class="form-select @error('codigoProducto') is-invalid @enderror" name="codigoProducto" id="salida_codigoProducto" required>
                                <option value="">Seleccione producto...</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->codigo }}" data-stock="{{ $producto->stock }}" @selected(old('codigoProducto') === $producto->codigo)>{{ $producto->nombre }} ({{ $producto->codigo }}) — stock {{ $producto->stock }}</option>
                                @endforeach
                            </select>
                            @error('codigoProducto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="salida_motivo" class="form-label">Motivo *</label>
                            <select class="form-select @error('motivo') is-invalid @enderror" name="motivo" id="salida_motivo" required>
                                <option value="">Seleccione motivo...</option>
                                <option value="Merma por Daño" @selected(old('motivo') === 'Merma por Daño')>Merma por daño</option>
                            </select>
                            @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="salida_cantidad" class="form-label">Cantidad *</label>
                            <input type="number" class="form-control @error('cantidad') is-invalid @enderror" name="cantidad" id="salida_cantidad" value="{{ old('cantidad') }}" min="1" step="1" required>
                            @error('cantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-solid">Registrar salida</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@vite(['resources/js/producto.js'])
