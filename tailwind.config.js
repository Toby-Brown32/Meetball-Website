export default {
  content: [
    "./resources/**/*.blade.php",
    "./app/View/Components/**/*.php",
    "./app/Support/**/*.php",
    "./app/Enums/**/*.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {
      colors: {
        ink: '#0b1020',
        brand: '#ead63d',
        team: {
          salmons: '#ff6f61',
          lemons: '#dff24a',
          bleus: '#4d86ff',
          greens: '#2ee08a',
        },
      },
      fontFamily: {
        display: ['Unbounded', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        body: ['Figtree', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'), // optional, if you used forms plugin
  ],
}
