@php
    $inicio = route('public.index');
    $telefono = preg_replace('/[\s()-]+/', '', (string) $contacto['telefono']);
    $tienda = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        '@id' => $inicio.'/#tienda',
        'name' => 'Congelandia',
        'url' => $inicio,
        'image' => $logo,
        'telephone' => preg_match('/^\+56\d{9}$/D', $telefono) && $telefono !== '+56912345678' ? $telefono : null,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $contacto['direccion'],
            'addressLocality' => 'Talca',
            'addressRegion' => 'Maule',
            'addressCountry' => 'CL',
        ],
        'hasMap' => $mapaUrl,
        'sameAs' => $instagramUrl ? [$instagramUrl] : null,
    ]);
@endphp
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($tienda) !!}</script>
