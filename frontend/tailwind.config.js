/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        // Palet Resmi: Hijau Tua, Hijau Muda, Orange
        'paud-green-dark': '#065f46',
        'paud-green-darker': '#064e3b',
        'paud-green-mid': '#047857',
        'paud-green-light': '#10b981',
        'paud-green-mint': '#34d399',
        'paud-green-soft': '#d1fae5',
        'paud-green-bg': '#ecfdf5',
        'paud-orange': '#f97316',
        'paud-orange-hover': '#ea580c',
        'paud-orange-light': '#fb923c',
        'paud-orange-soft': '#ffedd5',
        'paud-orange-border': '#fed7aa',
      },
      fontFamily: {
        sans: ['Plus Jakarta Sans', 'Segoe UI', 'sans-serif'],
        heading: ['Montserrat', 'Plus Jakarta Sans', 'sans-serif'],
      },
      boxShadow: {
        'paud-orange': '0 6px 18px rgba(249, 115, 22, 0.28)',
        'paud-green': '0 8px 24px rgba(6, 95, 70, 0.16)',
      },
      borderRadius: {
        'xl': '16px',
        '2xl': '22px',
      },
    },
  },
  corePlugins: {
    preflight: false, // Memastikan tidak merusak utilitas Bootstrap yang sudah ada
  },
  plugins: [],
};

