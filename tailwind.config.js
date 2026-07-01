/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./themes/**/*.js",
    "./themes/**/*.vue",
  ],
  theme: {
    extend: {},
  },
  plugins: [require('tailwindcss-safe-area')],
}

