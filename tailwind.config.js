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
        // Varias clases (Badge, Alert::typeMeta(), Label::colorOptions(),
        // BoardColumn::colorOptions(), Project::statusMeta(), y quien venga
        // después) arman sus clases Tailwind como strings PHP, no en
        // archivos .blade.php — sin escanearlas, Tailwind las omite en
        // silencio del CSS compilado (footgun recurrente: pasó de nuevo al
        // agregar BoardColumn::colorOptions(), que no estaba en esta lista
        // cuando esta lista enumeraba archivos uno por uno). Un glob amplio
        // sobre TODO app/ elimina la necesidad de mantener esta lista al
        // día cada vez que se agrega una paleta nueva — el costo de
        // escanear archivos PHP sin clases Tailwind es insignificante.
        './app/**/*.php',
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
