/** @type {import('tailwindcss').Config} */
module.exports = {
    darkMode: 'class',
    content: [
        './app/Views/**/*.php',
        './config/helpers.php',
        './public/assets/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                paper: {
                    50:  'rgb(var(--color-paper-50) / <alpha-value>)',
                    100: 'rgb(var(--color-paper-100) / <alpha-value>)',
                    200: 'rgb(var(--color-paper-200) / <alpha-value>)',
                    300: 'rgb(var(--color-paper-300) / <alpha-value>)',
                    400: 'rgb(var(--color-paper-400) / <alpha-value>)',
                },
                ink: {
                    900: 'rgb(var(--color-ink-900) / <alpha-value>)',
                    700: 'rgb(var(--color-ink-700) / <alpha-value>)',
                    500: 'rgb(var(--color-ink-500) / <alpha-value>)',
                    400: 'rgb(var(--color-ink-400) / <alpha-value>)',
                },
                forest: {
                    50:  'rgb(var(--color-forest-50) / <alpha-value>)',
                    100: 'rgb(var(--color-forest-100) / <alpha-value>)',
                    200: 'rgb(var(--color-forest-200) / <alpha-value>)',
                    500: 'rgb(var(--color-forest-500) / <alpha-value>)',
                    600: 'rgb(var(--color-forest-600) / <alpha-value>)',
                    700: 'rgb(var(--color-forest-700) / <alpha-value>)',
                },
                terracotta: {
                    50:  'rgb(var(--color-terracotta-50) / <alpha-value>)',
                    100: 'rgb(var(--color-terracotta-100) / <alpha-value>)',
                    200: 'rgb(var(--color-terracotta-200) / <alpha-value>)',
                    500: 'rgb(var(--color-terracotta-500) / <alpha-value>)',
                    600: 'rgb(var(--color-terracotta-600) / <alpha-value>)',
                    700: 'rgb(var(--color-terracotta-700) / <alpha-value>)',
                },
                amberstar: {
                    400: 'rgb(var(--color-amberstar-400) / <alpha-value>)',
                    500: 'rgb(var(--color-amberstar-500) / <alpha-value>)',
                },
            },
            fontFamily: {
                serif: ['Newsreader', 'Georgia', 'Cambria', 'Times New Roman', 'serif'],
                sans:  ['DM Sans', 'system-ui', '-apple-system', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
