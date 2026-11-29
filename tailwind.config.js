import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            screens: {
                xxl: '1400px',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Plus Jakarta Sans', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: '#4F46E5',
                success: '#059669',
                warning: '#D97706',
                danger: '#DC2626',
                info: '#0284C7',
                light: '#F1F5F9',
                defaultborder: '#E2E8F0',
                defaulttextcolor: '#0F172A',
                textmuted: '#64748B',
            },
        },
    },

    plugins: [forms],
};
