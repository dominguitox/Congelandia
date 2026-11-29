@extends('layouts.app')

@section('title', 'Ventas del día')

@section('content')
<div class="page">
    <div class="page-header">
        <div class="page-title">
            <h1>Ventas del día</h1>
            <p>Registradas el {{ $corte->format('d/m/Y') }} hasta las {{ $corte->format('H:i:s') }} ({{ config('app.timezone') }}).</p>
        </div>
        <a class="btn-outline" href="{{ route('dashboard.index') }}">Volver al panel</a>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Ventas registradas: {{ $ventas->total() }}</h2>
                <p>Importe vendido: ${{ number_format($total, 0, ',', '.') }}. Es el total registrado en las ventas, no necesariamente el dinero cobrado.</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="data-table-wrap" role="region" aria-label="Ventas del día, tabla desplazable" tabindex="0">
                <table class="data-table">
                    <caption class="visually-hidden">Detalle de ventas registradas hasta el momento indicado</caption>
                    <thead><tr>
                        <th scope="col">Venta</th><th scope="col">Fecha y hora</th><th scope="col">Artículos</th><th scope="col">Responsable</th><th scope="col">Importe</th>
                    </tr></thead>
                    <tbody>
                        @forelse($ventas as $venta)
                            <tr>
                                <td>{{ $venta->folio ?? '#'.$venta->idSalida }}</td>
                                <td>{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</td>
                                <td>{{ $venta->detalles->sum('cantidad') }}</td>
                                <td>{{ $venta->usuario->nombre ?? 'Sin usuario' }}</td>
                                <td>${{ number_format($venta->totalSalida, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No hay ventas registradas este día hasta el momento indicado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $ventas->onEachSide(2)->links('components.paginacion-tabla', ['nombre' => 'Páginas de ventas del día', 'etiqueta' => 'ventas']) }}
        </div>
    </div>
</div>
@endsection
