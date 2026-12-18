import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/*
 * Identité CCTP : bleu nuit + or.
 * La palette « blue » (et « indigo », utilisée par les composants Breeze) est
 * remplacée par la palette de marque : toutes les vues existantes qui utilisent
 * blue-900, blue-50… adoptent automatiquement l'identité, sans réécriture.
 */
const marque = {
    50: '#f3f6fb',
    100: '#e4eaf4',
    200: '#c9d5e8',
    300: '#a0b4d3',
    400: '#6f8bb8',
    500: '#4b6a9c',
    600: '#335183',
    700: '#233f6c',
    800: '#183055',
    900: '#101f3b',
    950: '#0a1428',
};

const or = {
    50: '#fbf8ef',
    100: '#f5ecd5',
    200: '#ebd8ab',
    300: '#dcbd7b',
    400: '#cfa65a',
    500: '#b98d42',
    600: '#987238',
    700: '#795a2f',
    800: '#5e462a',
    900: '#4a3824',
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
