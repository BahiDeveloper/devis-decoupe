/** @type {import('tailwindcss').Config} */
export default {
  // Configuration content (remplace purge)
  content: [
    "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
    "./storage/framework/views/*.php",
    "./resources/views/**/*.blade.php",
    "./resources/js/**/*.js",
    "./resources/js/**/*.vue",
  ],

  // Mode sombre
  darkMode: 'class',

  theme: {
    extend: {
      // Palette DYM simplifiée pour performance
      colors: {
        'dym-primary': {
          50: '#EFF6FF',
          100: '#DBEAFE',
          200: '#BFDBFE',
          300: '#93C5FD',
          400: '#60A5FA',
          500: '#3B82F6',
          600: '#2563EB',
          700: '#1D4ED8',
          800: '#1E40AF',
          900: '#1E3A8A',
          950: '#172554',
        },
        'dym-gray': {
          50: '#FAFAFA',
          100: '#F4F4F5',
          200: '#E4E4E7',
          300: '#D4D4D8',
          400: '#A1A1AA',
          500: '#71717A',
          600: '#52525B',
          700: '#3F3F46',
          800: '#27272A',
          900: '#18181B',
        },
      },

      // Typographie optimisée
      fontFamily: {
        'sans': ['Inter', 'ui-sans-serif', 'system-ui'],
        'mono': ['JetBrains Mono', 'ui-monospace'],
      },

      // Animations optimisées pour mobile
      animation: {
        'fade-in': 'fadeIn 0.15s ease-out',
        'slide-in': 'slideIn 0.15s ease-out',
        'scale-in': 'scaleIn 0.1s ease-out',
      },

      keyframes: {
        fadeIn: {
          '0%': { opacity: '0' },
          '100%': { opacity: '1' },
        },
        slideIn: {
          '0%': { opacity: '0', transform: 'translateY(-10px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        scaleIn: {
          '0%': { opacity: '0', transform: 'scale(0.95)' },
          '100%': { opacity: '1', transform: 'scale(1)' },
        },
      },

      // Transitions plus rapides
      transitionDuration: {
        '50': '50ms',
        '100': '100ms',
        '250': '250ms',
      },

      // Screens optimisés
      screens: {
        'xs': '475px',
        '3xl': '1920px',
      },
    },
  },

  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/typography'),
  ],

  // Safelist optimisée (remplace l'ancien format)
  safelist: [
    'dark',
    'dym-nav-item',
    'active',
    // Classes critiques
    'bg-blue-50', 'bg-green-50', 'bg-red-50', 'bg-yellow-50', 'bg-purple-50',
    'text-blue-700', 'text-green-700', 'text-red-700', 'text-yellow-700', 'text-purple-700',
    'text-blue-600', 'text-green-600', 'text-red-600', 'text-yellow-600', 'text-purple-600',
    'hover:bg-blue-50', 'hover:bg-green-50', 'hover:bg-purple-50',
    'hover:text-blue-700', 'hover:text-green-700', 'hover:text-purple-700',
    'dark:text-blue-400', 'dark:text-green-400', 'dark:text-purple-400',
    'dark:hover:bg-blue-900/20', 'dark:hover:bg-green-900/20', 'dark:hover:bg-purple-900/20',
    // Classes Alpine.js
    'rotate-90', 'rotate-180', '-rotate-90',
    'scale-95', 'scale-100', 'scale-105',
    'translate-x-0', '-translate-x-full', 'translate-y-0', '-translate-y-1',
    'opacity-0', 'opacity-100',
    // Classes responsives
    'lg:block', 'lg:hidden', 'md:hidden', 'sm:flex',
  ],

  // Configuration future pour optimisations
  future: {
    hoverOnlyWhenSupported: true,
  },
};