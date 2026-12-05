import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/offline/index.js',
                'resources/js/offline/bridge.js',
                'resources/js/venta.js',
                'resources/js/producto.js',

                'resources/css/app.css',
                'resources/css/theme/md3.css',
                'resources/css/theme/win7.css',
                'resources/css/theme/jorgelio.css',
                'resources/css/reportes.css',
                'resources/js/solicitudes-proveedor.js',

                'resources/css/theme/themes/aurora.css',
                'resources/css/theme/themes/esmeralda.css',
                'resources/css/theme/themes/coral.css',

                'resources/js/app.js',

                'resources/css/dashboard.css',

                'resources/css/inventario.css',

                'resources/css/historial.css',
                'resources/js/historial.js',

                'resources/css/clientes.css',
                'resources/js/clientes.js',

                'resources/css/pos.css',

                'resources/css/proveedores.css',
                'resources/js/proveedores.js',

                'resources/css/categorias.css',
                'resources/js/categorias.js',


                'resources/css/auth.css',

                'resources/css/public.css',
                'resources/js/consulta-publica.js',
                'resources/css/public-temas/fresco.css',
                'resources/css/public-temas/feria.css',
                'resources/css/public-temas/hielo.css',
            ],

            refresh: true,

            fonts: [
                bunny('Roboto', {
                    weights: [400, 500, 700],
                }),
                bunny('Instrument Sans', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Baloo 2', {
                    weights: [500, 600, 700],
                }),
                bunny('Fraunces', {
                    weights: [500, 600, 700],
                }),
                bunny('Anton', {
                    weights: [400],
                }),
            ],
        }),

        tailwindcss(),
    ],

    server: {
        watch: {
            ignored: [
                '**/storage/framework/views/**'
            ],
        },
    },
});
