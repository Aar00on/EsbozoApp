import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // El tema lo controla la clase `dark` en <html> (renderizada server-side
    // desde users.theme / cookie `theme`), no prefers-color-scheme.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Necesario desde Fase 3: `App\View\Components\Badge` arma sus clases de
        // color (bg-*/text-*) como strings PHP dentro de app/View/Components,
        // no en ningún .blade.php — sin este glob, Tailwind nunca las ve y las
        // omite en silencio del CSS compilado (mismo footgun de JIT ya anotado
        // en progress.md, pero a nivel de config, no solo de "falta build").
        './app/View/Components/**/*.php',
        // Alert::typeMeta() también arma clases de color como strings PHP
        // (chips de tipo en notificaciones y dropdown de campana).
        './app/Models/Alert.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Rojo coral de marca Esbozo, muestreado de docs/referencia/*.png.
                primary: {
                    50: '#FEF2F1',
                    100: '#FDE3E0',
                    200: '#FBCAC5',
                    300: '#F7A79E',
                    400: '#F97F70',
                    500: '#F44B3B', // base
                    600: '#E23324',
                    700: '#BE2418',
                    800: '#962019',
                    900: '#7A1E19',
                },
                // `bg-surface` sigue siendo el fondo claro de página; la
                // variante dark se usa como `dark:bg-surface-dark`.
                surface: {
                    DEFAULT: '#F7F8FA',
                    dark: '#111827', // gray-900
                },
            },
            borderRadius: {
                '2xl': '1rem',
            },
        },
    },

    plugins: [forms],
};
