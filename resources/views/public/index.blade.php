@extends('layouts.public')

@section('title', 'Congelandia | Productos congelados en Talca')
@section('descripcion', 'Tienda de congelados en el sector Av. Colín, Talca. Revisa el catálogo y consulta por WhatsApp por precios al por mayor y reparto en Talca.')

@section('content')
    @php
        $contacto = config('public.contacto');
        $waNumero = preg_replace('/\D+/', '', (string) $contacto['whatsapp']);
        $waUrl = $waNumero
            ? 'https://wa.me/' . $waNumero . '?text=' . urlencode('Hola Congelandia, quiero hacer un pedido.')
            : null;
        $mapaUrl = \App\Support\GoogleMapsUrl::validate($contacto['maps_url'] ?? null);
        $instagramUrl = \App\Support\InstagramUrl::from($contacto['instagram'] ?? null);
    @endphp

    <section class="pub-page-intro">
        <div class="pub-container">
            <h1>Productos congelados en Talca</h1>
            <p>Consulta productos, precios y reparto en Talca por WhatsApp.</p>

            <div class="pub-home-intro__actions">
                <a class="pub-btn pub-btn--primary" href="{{ route('public.catalogo') }}">Ver catálogo</a>
                @if($waUrl)
                    <a class="pub-btn pub-btn--accent" href="{{ $waUrl }}" target="_blank" rel="noopener">
                        @include('public.partials.whatsapp-icon')
                        Pedir por WhatsApp
                    </a>
                @endif
                <a class="pub-btn pub-btn--ghost" href="{{ $mapaUrl ?? route('public.contacto').'#ubicacion' }}"
                    @if($mapaUrl) target="_blank" rel="noopener" @endif>
                    @include('public.partials.location-icon')
                    Ver ubicación
                </a>
                @if($instagramUrl)
                    <a class="pub-btn pub-btn--ghost" href="{{ $instagramUrl }}" target="_blank" rel="noopener">
                        @include('public.partials.instagram-icon')
                        Visitar Instagram
                    </a>
                @endif
            </div>
        </div>
    </section>

    @if($categorias->isNotEmpty())
        <section class="pub-home-section">
            <div class="pub-container">
                <div class="pub-section-head">
                    <h2>Categorías</h2>
                </div>
                <ul class="pub-cats pub-home-categories" data-categorias-portada>
                    @foreach($categorias as $categoria)
                        <li>
                            <a class="pub-cat" href="{{ route('public.catalogo', ['categoria' => $categoria->idCategoria]) }}">
                                {{ $categoria->nombre }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if($productos->isNotEmpty())
        <section class="pub-home-section">
            <div class="pub-container">
                <div class="pub-section-head">
                    <h2>Productos del catálogo</h2>
                    <a class="pub-link-arrow" href="{{ route('public.catalogo') }}">Ver todos los productos</a>
                </div>
                <div class="pub-products-grid">
                    @foreach($productos as $producto)
                        @include('public.partials.producto-card', ['producto' => $producto])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
