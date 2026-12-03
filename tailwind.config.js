import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Segoe UI"', '"Plus Jakarta Sans"', 'Nunito', ...defaultTheme.fontFamily.sans],
                kemenkes: ['"VAG Rounded BT"', 'Nunito', '"Segoe UI"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                kemenkes: {
                    toska: '#00B9AD',
                    lime: '#CDDC29',
                    cyan: '#60C0D0',
                    orange: '#D88D2B',
                    dark: '#008a82',
                },
            },
        },
    },

    plugins: [forms],
};
