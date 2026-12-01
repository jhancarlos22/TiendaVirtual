import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// El panel usa los archivos de AdminLTE ya publicados en public/vendor (no requiere compilar).
// Vite queda disponible por si más adelante se agregan estilos o scripts propios.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
