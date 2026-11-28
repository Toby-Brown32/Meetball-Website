export default {
  content: [
    "./resources/**/*.blade.php",
    "./app/View/Components/**/*.php",
    "./app/Support/**/*.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {},
  },
  plugins: [
    require('@tailwindcss/forms'), // optional, if you used forms plugin
  ],
}