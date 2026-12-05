<dialog class="pub-consulta" id="pub-consulta" aria-labelledby="pub-consulta-titulo"
    data-consulta="{{ $whatsappNumero }}" closedby="any">
    <div class="pub-consulta__head">
        <div class="pub-consulta__titulo">
            <span class="pub-consulta__icon">@include('public.partials.carrito-icon')</span>
            <h1 id="pub-consulta-titulo">Mi consulta</h1>
            <form method="dialog">
                <button class="pub-btn pub-btn--ghost pub-btn--icon" type="submit" aria-label="Cerrar" autofocus>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </form>
        </div>
        <p>Arma tu lista para preguntar por disponibilidad y precios.</p>
    </div>
    <div class="pub-consulta__contenido">
        <div class="pub-consulta__vacia" data-consulta-vacia>
            <strong>Aún no has agregado productos.</strong>
            <p>Usa el botón «Agregar» en los productos que te interesan.</p>
            @if(request()->routeIs('public.index', 'public.catalogo'))
                <form method="dialog">
                    <button class="pub-btn pub-btn--ghost" type="submit">Seguir explorando</button>
                </form>
            @else
                <a class="pub-btn pub-btn--ghost" href="{{ route('public.catalogo') }}">Ver catálogo</a>
            @endif
        </div>
        <ul class="pub-consulta__list" data-consulta-lista></ul>
    </div>
    <div class="pub-consulta__acciones" data-consulta-acciones hidden>
        <div class="pub-consulta__resumen">
            <strong>Resumen</strong>
            <span data-consulta-unidades></span>
        </div>
        <a class="pub-btn pub-btn--accent pub-btn--block" data-consulta-whatsapp target="_blank" rel="noopener">
            @include('public.partials.whatsapp-icon')
            Abrir consulta en WhatsApp
        </a>
        <p>Podrás revisar el mensaje antes de enviarlo.</p>
    </div>
    <p class="visually-hidden" role="status" data-consulta-estado-panel></p>
</dialog>
<p class="visually-hidden" role="status" data-consulta-estado></p>
