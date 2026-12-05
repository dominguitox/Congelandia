@php
    $imagen = $producto->imagenes->first();
    $ruta = $imagen?->rutaImagen;
    $existe = $ruta && file_exists(public_path($ruta));
    $optimizada = $existe
        ? 'images/productos/opt/' . pathinfo($ruta, PATHINFO_FILENAME) . '.webp'
        : null;
    $src = $optimizada && file_exists(public_path($optimizada))
        ? asset($optimizada)
        : ($existe ? asset($ruta) : null);

    $precioAnterior = $producto->precioActual?->precioVenta;
    $precio = $producto->precioPublico();
    $descuento = (float) $producto->descuento_vigente;
    $enOferta = $descuento > 0;
    $categoria = $producto->categoria?->nombre ?? 'Sin categoría';

    $whatsapp = preg_replace('/\D+/', '', (string) config('public.contacto.whatsapp'));
    $consulta = $whatsapp
        ? 'https://wa.me/' . $whatsapp . '?text=' . urlencode(
            'Hola Congelandia, quiero consultar por ' . $producto->nombre . ' (' . $producto->codigo . ').'
        )
        : null;
@endphp

<article class="pub-product {{ $src ? '' : 'pub-product--sin-foto' }}">
    @if($src)
        <div class="pub-product__media">
            <img src="{{ $src }}" alt="{{ $imagen->alt ?? $producto->nombre }}" width="900" height="675"
                loading="lazy">
        </div>
    @endif

    <div class="pub-product__body">
        <div class="pub-product__meta">
            <p class="pub-product__cat">{{ $categoria }}</p>
            @if($enOferta)
                <span class="pub-offer">Oferta -{{ rtrim(rtrim(number_format($descuento, 2, ',', ''), '0'), ',') }}%</span>
            @endif
        </div>
        <h3 class="pub-product__title">{{ $producto->nombre }}</h3>

        @if($producto->descripcion)
            <p class="pub-product__desc">{{ $producto->descripcion }}</p>
        @endif

        <div class="pub-product__foot">
            @if($precio !== null && $enOferta)
                <dl class="pub-product__prices">
                    <div class="pub-price--previous">
                        <dt>Antes</dt>
                        <dd><s>${{ number_format((float) $precioAnterior, 0, ',', '.') }}</s></dd>
                    </div>
                    <div class="pub-price">
                        <dt>Ahora</dt>
                        <dd>${{ number_format($precio, 0, ',', '.') }} <small>CLP</small></dd>
                    </div>
                </dl>
            @elseif($precio !== null)
                <span class="pub-price">
                    ${{ number_format($precio, 0, ',', '.') }}
                    <small>CLP</small>
                </span>
            @else
                <span class="pub-price--pending">Precio por confirmar</span>
            @endif

            @if($consulta)
                <a class="pub-product__cta" href="{{ $consulta }}" target="_blank" rel="noopener"
                    data-consulta-directa
                    aria-label="Consultar por {{ $producto->nombre }} en WhatsApp">
                    Consultar
                </a>
                <button class="pub-product__cta" type="button" data-consulta-agregar
                    data-codigo="{{ $producto->codigo }}" data-nombre="{{ $producto->nombre }}"
                    aria-label="Agregar {{ $producto->nombre }} a mi consulta" hidden>Agregar</button>
            @endif
        </div>
    </div>
</article>
