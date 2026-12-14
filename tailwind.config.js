module.exports = {
  content: ['./*.php', './{owner,staff,admin,booking,onboarding,themes,includes,integrations}/**/*.php', './assets/js/*.js'],
  theme: {
    extend: {
      fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'], brand: ['Outfit', 'sans-serif'], serif: ['"Cormorant Garamond"', 'Georgia', 'serif'] },
      colors: { accent: 'rgb(var(--accent) / <alpha-value>)', side: 'rgb(var(--side) / <alpha-value>)', ink: '#0f0e0c', cream: '#f9f6f1', brand: { 50: '#f0fdfa', 100: '#ccfbf1', 200: '#99f6e4', 300: '#5eead4', 400: '#2dd4bf', 500: '#14b8a6', 600: '#0d9488', 700: '#0f766e', 800: '#115e59', 900: '#134e4a' }, sand: '#f3eee6', tan: '#b8946c', teal: { brand: '#2f5d55' } },
    },
  },
};
