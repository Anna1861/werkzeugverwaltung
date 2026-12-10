import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Design-System v2 "Premium Industrial" – siehe docs/design-system.md.
 * Farben ersetzen die Tailwind-Standardpalette vollständig (kein gray/indigo …).
 */

/** @type {import('tailwindcss').Config} */
export default {
    content: ['./storage/framework/views/*.php', './resources/views/**/*.blade.php'],

    theme: {
        colors: {
            transparent: 'transparent',
            current: 'currentColor',
            white: '#FFFFFF',
            black: '#000000',

            navy: { DEFAULT: '#0F1B2D', hover: '#1A2A42', text: '#A9B4C6' },
            primary: { DEFAULT: '#2557D6', hover: '#1D46B0', soft: '#EAF0FD' },
            page: '#F5F7FA',
            surface: '#FFFFFF',
            border: '#E3E8EF',
            divider: '#EEF2F6',
            // Token "text" heißt hier "ink", um Klassen wie text-text zu vermeiden.
            ink: { DEFAULT: '#1A2230', secondary: '#5B6576', muted: '#8A93A3' },

            success: { DEFAULT: '#1E7A46', soft: '#E8F5EE' },
            warning: { DEFAULT: '#B45309', soft: '#FEF3E2' },
            danger: { DEFAULT: '#B42318', soft: '#FDECEC' },
            violet: { DEFAULT: '#5B3F99', soft: '#F0EBFA' },
            neutral: { DEFAULT: '#667085', soft: '#F1F3F6' },
        },

        extend: {
            fontFamily: {
                sans: ['"Geist Sans"', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                // Typo-Skala: Seitentitel 24/600, Abschnitt 16/600, Kartentitel 14/600,
                // Kennzahl 28/600, Tabelle 14/400, sekundär 13/400
                title: ['24px', { lineHeight: '32px', fontWeight: '600' }],
                section: ['16px', { lineHeight: '24px', fontWeight: '600' }],
                card: ['14px', { lineHeight: '20px', fontWeight: '600' }],
                metric: ['28px', { lineHeight: '34px', fontWeight: '600' }],
                body: ['14px', { lineHeight: '20px' }],
                meta: ['13px', { lineHeight: '18px' }],
            },
            borderRadius: {
                control: '8px',
                panel: '12px',
            },
            boxShadow: {
                panel: '0 1px 2px rgba(16, 24, 40, .04)',
                overlay: '0 12px 32px -4px rgba(16, 24, 40, .16), 0 4px 8px -2px rgba(16, 24, 40, .06)',
            },
            width: {
                sidebar: '248px',
            },
            padding: {
                sidebar: '248px',
            },
        },
    },

    plugins: [forms],
};
