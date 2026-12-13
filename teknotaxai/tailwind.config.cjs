/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './404.php',
    './router.php',
    './views/**/*.php',
    './includes/**/*.php',
    './assets/js/**/*.js'
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Plus Jakarta Sans', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif'],
        mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace']
      },
      colors: {
        navy: {
          950: '#070D19',
          900: '#0F172A',
          800: '#1E293B',
          700: '#334155'
        },
        brand: {
          50: '#fff1f2',
          100: '#ffe4e6',
          600: '#dc2626',
          700: '#b91c1c'
        }
      }
    }
  },
  plugins: []
};
