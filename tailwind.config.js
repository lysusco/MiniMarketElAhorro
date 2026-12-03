import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Base oscura (identidad del proyecto).
                'bg': { 100: '#F1F5F9', 200: '#FFFFFF', 300: '#E2E8F0' },
                // Esmeralda: "ahorro", acciones principales.
                'primary': { 100: '#059669', 200: '#10B981', 300: '#047857' },
                // Cielo: enlaces, foco e información.
                'accent': { 100: '#0284C7', 200: '#0369A1' },
                // Ámbar: fiado y cartera por cobrar.
                'sol': { 100: '#F59E0B', 200: '#B45309' },
                // Coral: alertas y stock bajo.
                'coral': { 100: '#E11D48', 200: '#BE123C' },
                'text': { 100: '#0F172A', 200: '#475569' },
            },
            boxShadow: {
                glow: '0 0 0 1px rgba(110,231,183,.15), 0 10px 40px -10px rgba(16,185,129,.35)',
                card: '0 1px 2px rgba(15,23,42,.06), 0 8px 24px -12px rgba(15,23,42,.18)',
            },
        },
    },

    plugins: [forms],
};
