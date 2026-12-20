import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Brand typography (see BRAND_STYLE_GUIDE.md)
                sans: ['"Helvetica Neue"', 'Helvetica', 'Arial', ...defaultTheme.fontFamily.sans],
                heading: ['"Avenir Next"', '"Avenir"', '"Helvetica Neue"', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Brand palette
                navy: {
                    DEFAULT: '#00204A',
                    light: '#0B3568',
                    dark: '#001633',
                },
                aqua: {
                    pale: '#DDFBFC',
                    DEFAULT: '#70DDE8',
                    dark: '#2BA8B8',
                },
                'blue-grey': '#52677F',
                mist: '#F3FAFB',
                // Neutrals that replace the grey, indigo, blue and green UI colours
                // so the whole interface sits in the brand palette.
                gray: colors.slate,
                indigo: colors.sky,
                blue: colors.sky,
                green: colors.teal,
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(0 32 74 / 0.06), 0 1px 3px 0 rgb(0 32 74 / 0.08)',
            },
        },
    },

    plugins: [forms],
};
