<!DOCTYPE html>
<html lang="es-CL">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $contacto = config('public.contacto');
        $instagramUrl = \App\Support\InstagramUrl::from($contacto['instagram']);
        $mapaUrlHeader = \App\Support\GoogleMapsUrl::validate($contacto['maps_url'] ?? null);
        $whatsappNumero = preg_replace('/\D+/', '', (string) $contacto['whatsapp']);
        $whatsappUrl = $whatsappNumero
            ? 'https://wa.me/' . $whatsappNumero . '?text=' . urlencode('Hola Congelandia, quiero hacer una consulta.')
            : null;
        $tituloSeo = trim($__env->yieldContent('title', 'Congelandia'));
        $descripcionSeo = trim($__env->yieldContent('descripcion'));
        $rutaActual = request()->route()?->getName();
        $esPaginaPublica = in_array($rutaActual, ['public.index', 'public.catalogo', 'public.contacto'], true);
        $urlCanonica = $esPaginaPublica ? route($rutaActual) : null;
        $imagenSocial = asset('images/brand/logo-marca.webp');
    @endphp

    <title>{{ $tituloSeo }}</title>
    <meta name="theme-color" content="#082b45">
    @if(!$esPaginaPublica || app()->environment('local', 'staging') || ($rutaActual === 'public.catalogo' && filled(request()->query('q'))))
        <meta name="robots" content="noindex, follow">
    @endif

    @if($esPaginaPublica)
        <link rel="canonical" href="{{ $urlCanonica }}">
        <meta name="description" content="{{ $descripcionSeo }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Congelandia">
        <meta property="og:locale" content="es_CL">
        <meta property="og:title" content="{{ $tituloSeo }}">
        <meta property="og:description" content="{{ $descripcionSeo }}">
        <meta property="og:image" content="{{ $imagenSocial }}">
        <meta property="og:image:alt" content="Logo de Congelandia">
        <meta property="og:url" content="{{ $urlCanonica }}">
        <meta name="twitter:card" content="summary">
    @endif

    @if(request()->routeIs('public.index') && $mapaUrlHeader && filled($contacto['direccion']))
        @include('public.partials.tienda-json-ld', ['mapaUrl' => $mapaUrlHeader, 'logo' => $imagenSocial])
    @endif

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    @fonts
    @vite([
        'resources/css/app.css',
        'resources/css/public.css',
        'resources/css/public-temas/hielo.css',
        'resources/js/app.js',
        'resources/js/public-nav.js',
    ])

    @stack('css')

    @php($conSesion = auth()->check() || session()->has('usuario') || session()->has('user') || session()->has('idUsuario'))
</head>

<body class="pub-body d-flex flex-column min-vh-100 {{ $conSesion ? 'public-con-sesion' : '' }}" data-estilo="hielo">
    @php($usuarioSesion = session('usuario'))
    @php($nombreSesion = auth()->user()->nombre ?? (is_object($usuarioSesion) ? ($usuarioSesion->nombre ?? 'Usuario') : 'Usuario'))

    @if($conSesion)
        <div class="pub-session-bar">
            <div class="pub-container">
                <a class="pub-btn pub-btn--accent pub-btn--sm" href="{{ route('dashboard.index') }}">
                    Ir al panel
                </a>

                @if(isset($version) && $version)
                    <div class="d-none d-md-flex align-items-center gap-2 small">
                        <span><strong>Versión:</strong> {{ $version->numero }}</span>
                        <a href="{{ url('/version-info') }}" target="_blank" class="text-decoration-underline">Ver detalles</a>
                    </div>
                @endif

                <span class="small text-truncate">
                    <span class="d-none d-sm-inline">Sesión iniciada como </span>
                    <strong>{{ $nombreSesion }}</strong>
                </span>
            </div>
        </div>

        <div class="public-session-spacer" aria-hidden="true"></div>
    @endif

    <div class="pub-topbar">
        <div class="pub-container">
            <span class="pub-topbar__group">
                <span>{{ $contacto['horario'] }}</span>
                <a href="tel:{{ preg_replace('/\s+/', '', $contacto['telefono']) }}">
                    {{ $contacto['telefono'] }}
                </a>
            </span>
        </div>
    </div>

    <nav class="pub-nav">
        <div class="pub-container">
            <a class="pub-brand" href="{{ route('public.index') }}">
                <span class="pub-brand__mark">
                    <img src="{{ asset('images/brand/logo-marca.webp') }}" alt="" width="56" height="56">
                </span>
                <span class="pub-brand__text">
                    <span class="pub-brand__name">Congelandia</span>
                    <span class="pub-brand__tag">El mundo de los congelados</span>
                </span>
            </a>

            <button class="pub-nav__toggle" type="button" data-bs-toggle="collapse"
                data-bs-target="#pubNav" aria-controls="pubNav" aria-expanded="false"
                aria-label="Abrir navegación">
                <span></span>
            </button>

            <div class="collapse pub-nav__collapse" id="pubNav">
                <ul class="pub-nav__links">
                    <li>
                        <a class="{{ request()->routeIs('public.index') ? 'is-active' : '' }}"
                            href="{{ route('public.index') }}">Inicio</a>
                    </li>
                    <li>
                        <a class="{{ request()->routeIs('public.catalogo') ? 'is-active' : '' }}"
                            href="{{ route('public.catalogo') }}">Catálogo</a>
                    </li>
                    <li>
                        <a class="{{ request()->routeIs('public.contacto') ? 'is-active' : '' }}"
                            href="{{ route('public.contacto') }}">Contacto</a>
                    </li>
                </ul>

                <div class="pub-nav__actions">
                    <form class="pub-search" action="{{ route('public.catalogo') }}" method="GET" role="search">
                        <input type="search" name="q"
                            value="{{ request()->routeIs('public.catalogo') ? request('q') : '' }}"
                            placeholder="Buscar productos" aria-label="Buscar productos">
                        <button type="submit" aria-label="Buscar">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.5-3.5"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <div class="pub-nav__shortcuts">
                @if($whatsappUrl)
                    <a class="pub-btn pub-btn--icon pub-nav__shortcut--whatsapp" href="{{ $whatsappUrl }}" target="_blank"
                        rel="noopener" aria-label="Pedir por WhatsApp" title="Pedir por WhatsApp">
                        @include('public.partials.whatsapp-icon')
                    </a>
                @endif
                @if($instagramUrl)
                    <a class="pub-btn pub-btn--icon pub-nav__shortcut--instagram" href="{{ $instagramUrl }}" target="_blank"
                        rel="noopener" aria-label="Visitar Instagram" title="Visitar Instagram">
                        @include('public.partials.instagram-icon')
                    </a>
                @endif
                <a class="pub-btn pub-btn--icon pub-nav__shortcut--maps" href="{{ $mapaUrlHeader ?? route('public.contacto').'#ubicacion' }}"
                    @if($mapaUrlHeader) target="_blank" rel="noopener" @endif aria-label="Ver ubicación" title="Ver ubicación">
                    @include('public.partials.location-icon')
                </a>
                @if($whatsappUrl)
                    <button class="pub-btn pub-btn--ghost pub-nav__shortcut--consulta {{ request()->routeIs('public.catalogo') ? 'pub-nav__shortcut--consulta-extendida' : '' }}" type="button" data-consulta-abrir
                        aria-haspopup="dialog" aria-controls="pub-consulta" hidden>
                        @include('public.partials.carrito-icon')
                        <span class="pub-nav__consulta-texto">Mi consulta</span><span data-consulta-total></span>
                    </button>
                @endif
                @unless(request()->routeIs('public.catalogo'))
                    <a class="pub-btn pub-btn--primary pub-nav__catalogo" href="{{ route('public.catalogo') }}">Ver catálogo</a>
                @endunless
            </div>
        </div>
    </nav>

    <main class="pub-main flex-grow-1">
        @yield('content')
    </main>

    <footer class="pub-footer">
        <div class="pub-container">
            <div class="pub-footer__grid">
                <div>
                    <a class="pub-footer__brand" href="{{ route('public.index') }}">
                        <img src="{{ asset('images/brand/logo-marca.webp') }}" alt="" width="72"
                            height="72">
                        <span>
                            <strong>Congelandia</strong>
                            <span>El mundo de los congelados</span>
                        </span>
                    </a>

                    <p>
                        Congelados de calidad para compartir en casa o en tu negocio.
                        Revisa el catálogo y coordina tu pedido con nosotros.
                    </p>
                </div>

                <div>
                    <h2>Navegación</h2>
                    <ul>
                        <li><a href="{{ route('public.index') }}">Inicio</a></li>
                        <li><a href="{{ route('public.catalogo') }}">Catálogo</a></li>
                        <li><a href="{{ route('public.contacto') }}">Contacto</a></li>
                    </ul>
                </div>

                <div>
                    <h2>Contacto</h2>
                    <ul>
                        <li>
                            <a href="tel:{{ preg_replace('/\s+/', '', $contacto['telefono']) }}">
                                {{ $contacto['telefono'] }}
                            </a>
                        </li>
                        <li>
                            <a href="mailto:{{ $contacto['email'] }}">{{ $contacto['email'] }}</a>
                        </li>
                        <li>{{ $contacto['direccion'] }}</li>
                        <li>{{ $contacto['horario'] }}</li>
                        @if($instagramUrl)
                            <li>
                                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener">{{ \App\Support\InstagramUrl::label($instagramUrl) }}</a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="pub-footer__bottom">
                <div class="pub-footer__legal">
                    <span>&copy; {{ date('Y') }} Congelandia. Todos los derechos reservados.</span>
                    @if(isset($version) && $version)
                        <span>Versión {{ $version->numero }}</span>
                    @endif
                </div>
                <span>Desarrollado por <a href="https://www.paginaswebtalca.com/" target="_blank" rel="noopener noreferrer">PaginasWebTalca</a></span>
            </div>
        </div>
    </footer>

    @if($whatsappUrl)
        @include('public.partials.consulta')
        @vite('resources/js/consulta-publica.js')
    @endif
    @stack('scripts')
</body>

</html>
