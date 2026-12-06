import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

const accents = ['violet', 'indigo', 'blue', 'emerald', 'green', 'amber', 'orange', 'red'];

function accentTokens(shades) {
    return Object.fromEntries(accents.map((family) => [
        family,
        Object.fromEntries(Object.entries(shades).map(([shade, token]) => [shade, `${family}-${token}`])),
    ]));
}

function themedColors(palette) {
    function color(token, hex) {
        const digits = hex.slice(1);
        const parts = digits.length === 3 ? [...digits].map((digit) => digit.repeat(2)) : digits.match(/../g);
        const channels = parts.map((channel) => Number.parseInt(channel, 16)).join(' ');
        return `rgb(var(--theme-${token}, ${channels}) / <alpha-value>)`;
    }

    return Object.fromEntries(Object.entries(palette).map(([family, tokens]) => [
        family,
        typeof tokens === 'string'
            ? color(tokens, colors[family])
            : Object.fromEntries(Object.entries(tokens).map(([shade, token]) => [shade, color(token, colors[family][shade])])),
    ]));
}

const neutralText = { 400: 'muted', 500: 'muted', 600: 'secondary', 700: 'secondary', 800: 'text', 900: 'text' };
const neutralBorders = { 100: 'divider', 200: 'border', 300: 'control-border', 400: 'control-border' };
const backgrounds = themedColors({
    ...accentTokens({ 50: 'soft', 100: 'tint', 200: 'tint' }),
    white: 'surface',
    slate: { 50: 'canvas', 100: 'raised', 200: 'raised', 300: 'control-border' },
    gray: { 50: 'canvas', 100: 'raised', 200: 'raised', 300: 'control-border', 700: 'raised', 800: 'surface', 900: 'canvas' },
});
const borders = themedColors({
    ...accentTokens({ 100: 'border', 200: 'border', 300: 'border' }),
    slate: neutralBorders,
    gray: { ...neutralBorders, 500: 'control-border', 600: 'border', 700: 'border' },
});
const focusColors = themedColors({ violet: { 500: 'violet-ink', 600: 'violet-ink' }, indigo: { 500: 'indigo-ink', 600: 'indigo-ink' } });

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', '[data-theme="dark"]'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            // Backgrounds, text, and borders use different tokens so white
            // lettering on primary actions keeps its original colour.
            backgroundColor: backgrounds,
            gradientColorStops: backgrounds,
            textColor: themedColors({
                ...accentTokens({ 400: 'ink', 500: 'ink', 600: 'ink', 700: 'ink', 800: 'ink', 900: 'ink' }),
                slate: neutralText,
                gray: neutralText,
            }),
            borderColor: borders,
            divideColor: borders,
            ringColor: focusColors,
            outlineColor: focusColors,
            ringOffsetColor: themedColors({ white: 'surface', gray: { 800: 'surface' } }),
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
