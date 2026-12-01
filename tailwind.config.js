import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', '[data-theme="dark"]'],

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/inertia.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    DEFAULT: 'rgb(var(--brand-rgb) / <alpha-value>)',
                    hover: 'rgb(var(--brand-hover-rgb) / <alpha-value>)',
                    accent: 'rgb(var(--brand-accent-rgb) / <alpha-value>)',
                    fg: 'rgb(var(--brand-fg-rgb) / <alpha-value>)',
                },
            },
        },
    },

    plugins: [forms],
};
