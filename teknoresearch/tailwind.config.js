/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './templates/**/*.php',
    './src/**/*.php',
    './assets/js/**/*.js'
  ],
  theme: {
    extend: {
      fontFamily: {
        serif: ['Newsreader', 'Georgia', 'Cambria', '"Times New Roman"', 'serif'],
        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace']
      },
      colors: {
        alabaster: '#FAFAF8',
        sand: '#F3F2EE',
        ink: '#111827',
        slateink: '#374151',
        muted: '#57534E',
        navy: {
          50: '#EFF4FF',
          100: '#DBE6FE',
          200: '#BFD3FE',
          300: '#93C5FD',
          600: '#1D4ED8',
          700: '#1E40AF',
          800: '#17307A',
          900: '#0F2A5F',
          950: '#091A3E'
        }
      }
    }
  },
  plugins: []
};
