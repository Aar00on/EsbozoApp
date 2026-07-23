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
        // Tablero\Index::columnaMeta() (Fase 4b), mismo footgun: colores de
        // columna armados como strings PHP, no en un .blade.php.
        './app/Livewire/Tablero/Index.php',
        // Label::colorOptions() (Fase G), mismo footgun: paleta de colores
        // de etiquetas armada como strings PHP.
        './app/Models/Label.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Tipografía oficial de marca Esbozo (antes Inter).
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Naranja/coral oficial de marca Esbozo: #FD4F3F.
                primary: {
                    50: '#FFF6F5',
                    100: '#FFEDEC',
                    200: '#FFDCD9',
                    300: '#FEC1BC',
                    400: '#FE8D82',
                    500: '#FD4F3F', // base
                    600: '#D74336',
                    700: '#AC362B',
                    800: '#842921',
                    900: '#601E18',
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
