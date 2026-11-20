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
                'bg': { 100: '#0F1C2E', 200: '#162440', 300: '#243455' },
                // Esmeralda: "ahorro", acciones principales.
                'primary': { 100: '#059669', 200: '#10B981', 300: '#6EE7B7' },
                // Cielo: enlaces, foco e información.
                'accent': { 100: '#0284C7', 200: '#7DD3FC' },
                // Ámbar: fiado y cartera por cobrar.
                'sol': { 100: '#F59E0B', 200: '#FCD34D' },
                // Coral: alertas y stock bajo.
                'coral': { 100: '#E11D48', 200: '#FB7185' },
                'text': { 100: '#FFFFFF', 200: '#C7D2E0' },
            },
            boxShadow: {
                glow: '0 0 0 1px rgba(110,231,183,.15), 0 10px 40px -10px rgba(16,185,129,.35)',
                card: '0 1px 0 0 rgba(255,255,255,.04) inset, 0 20px 40px -24px rgba(0,0,0,.6)',
            },
        },
    },

    plugins: [forms],
};
