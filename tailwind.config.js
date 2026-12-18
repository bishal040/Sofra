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
            colors: {
                tgtg: {
                    teal: '#064E3B',         // Deep Bengal Emerald
                    'teal-dark': '#043A2C',
                    forest: '#03291F',
                    deep: '#021C15',
                    emerald: '#0B6E52',
                    apple: '#0F8A66',
                    mint: '#34D399',
                    'mint-bright': '#6EE7B7',
                    'mint-soft': '#ECFDF5',
                    cream: '#FAFAF7',        // Warm Minimalist Paper
                    'cream-alt': '#F2F3EE',  // Subtle Stone
                    ecru: '#E7E9E2',
                    yellow: '#F5C443',       // Warm Bengal Gold
                    lemon: '#FEF3C7',
                    coral: '#C84B31',        // Restrained Terracotta Crimson
                    'coral-soft': '#FEF2F2',
                    peach: '#D97706',
                    'peach-soft': '#FFFBEB',
                    ink: '#0F1A17',
                    secondary: '#33423D',
                    muted: '#576761',
                    border: '#E2E6E3',
                    subtle: '#F1F3F1',
                },
            },
            fontFamily: {
                sans: ['"Hind Siliguri"', '"Noto Sans Bengali"', ...defaultTheme.fontFamily.sans],
                display: ['"Hind Siliguri"', '"Noto Sans Bengali"', ...defaultTheme.fontFamily.sans],
                bangla: ['"Hind Siliguri"', '"Noto Sans Bengali"', 'sans-serif'],
                mono: ['"JetBrains Mono"', '"Hind Siliguri"', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                pill: '9999px',
                control: '10px',
                card: '14px',
                panel: '18px',
            },
            boxShadow: {
                tgtg: '0 2px 10px rgba(6, 78, 59, 0.06), 0 8px 24px -12px rgba(6, 78, 59, 0.14)',
                'tgtg-lg': '0 6px 20px rgba(6, 78, 59, 0.08), 0 20px 44px -18px rgba(6, 78, 59, 0.20)',
            },
            transitionTimingFunction: {
                'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },

    plugins: [forms],
};
