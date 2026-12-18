import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/*
 * Identité CCTP : bleu, blanc, rouge (couleurs de l'affiche et du logo).
 * La palette « blue » (et « indigo », utilisée par les composants Breeze) est
 * remplacée par la palette de marque : toutes les vues existantes qui utilisent
 * blue-900, blue-50… adoptent automatiquement l'identité, sans réécriture.
 */
const marque = {
    50: '#eff5fd',
    100: '#dce8fa',
    200: '#bcd2f4',
    300: '#8db2ea',
    400: '#5a8bdb',
    500: '#3569c6',
    600: '#2456ad',
    700: '#1d4892',
    800: '#1a3c78',
    900: '#153264',
    950: '#0d2045',
};

// Accent rouge (variante « bleu, blanc, rouge » d'après l'affiche du CCTP).
// La clé reste « or » pour ne pas toucher aux vues.
const or = {
    50: '#fff1f2',
    100: '#ffe1e4',
    200: '#ffb3ba',
    300: '#ff8a95',
    400: '#f0505f',
    500: '#d92c3d',
    600: '#c01f30',
    700: '#9f1826',
    800: '#831722',
    900: '#6c1720',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Manrope Variable"', 'Manrope', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                blue: marque,
                indigo: marque,
                marque,
                or,
                gray: colors.slate,
            },
            boxShadow: {
                carte: '0 1px 2px rgba(16,31,59,.04), 0 8px 24px -12px rgba(16,31,59,.12)',
                'carte-hover': '0 2px 4px rgba(16,31,59,.05), 0 18px 40px -16px rgba(16,31,59,.25)',
            },
            maxWidth: {
                site: '80rem',
            },
        },
    },

    plugins: [forms],
};
