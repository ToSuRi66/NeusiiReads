/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './app/Views/**/*.php',
        './config/helpers.php',
        './public/assets/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                paper: {
                    50:  '#FFFDF9',
                    100: '#FAF7F2',
                    200: '#F3EDE3',
                    300: '#E8E0D4',
                    400: '#D5C8B6',
                },
                ink: {
                    900: '#2B2520',
                    700: '#4A4038',
                    500: '#6B5E53',
                    400: '#8C7D70',
                },
                forest: {
                    50:  '#EEF4F0',
                    100: '#D7E6DC',
                    200: '#B5D1BF',
                    500: '#3D6A54',
                    600: '#2F5241',
                    700: '#233F32',
                },
                terracotta: {
                    50:  '#FBF1EC',
                    100: '#F5DDD1',
                    200: '#E8BEAA',
                    500: '#B86B47',
                    600: '#9E5636',
                    700: '#7E4328',
                },
                amberstar: {
                    400: '#D99B38',
                    500: '#C48625',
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
