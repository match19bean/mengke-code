import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';
import colors from 'tailwindcss/colors.js';
import flowbite from 'flowbite/plugin.js';

export default {
  content: [
    './app/Filament/**/*.php',
    './resources/js/**/*.vue',
    './resources/js/**/**/*.vue',
    './resources/views/**/*.blade.php',
    './resources/views/components/**/*.blade.php',
    './resources/views/components/**/**/*.blade.php',
    './resources/views/components/**/**/**/*.blade.php',
    './resources/views/filament/**/*.blade.php',
    './resources/views/livewire/**/*.blade.php',
    './node_modules/flowbite/**/*.js',
    './storage/framework/views/*.php',
    './vendor/filament/**/*.blade.php',
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
  ],
  plugins: [
    forms,
    typography,
    flowbite,
    function ({ addComponents }) {
      addComponents({
        '.text-page-title': {
          '@apply text-xl md:text-[32px] lg:text-[40px] font-bold break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-page-subtitle': {
          '@apply text-xs font-bold md:text-[18px] lg:text-xl break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-page-description': {
          '@apply text-base md:text-2xl lg:text-4xl font-bold break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-card-title': {
          '@apply text-sm font-bold md:text-[18px] lg:text-xl break-all wrap-break-word whitespace-normal leading-snug':
            {},
        },
        '.text-card-description': {
          '@apply text-xs lg:text-[18px] break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-row-title': {
          '@apply text-[18px] font-bold md:text-xl break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-column-title': {
          '@apply font-bold text-[18px] md:text-xl lg:text-2xl break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-button-icon': {
          '@apply text-sm md:text-[18px] lg:text-2xl break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-auction-title': {
          '@apply text-[18px] md:text-[24px] lg:text-[28px] font-bold break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
        '.text-auction-description': {
          '@apply text-[18px] md:text-[18px] lg:text-[18px] font-bold break-all wrap-break-word whitespace-normal leading-[1.8]':
            {},
        },
      });
    },
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          100: '#ffe9d8',
          200: '#ffceaf',
          300: '#ffb286',
          400: '#ff9660',
          500: '#D55928',
          600: '#aa471e',
          700: '#7f3415',
          800: '#55220b',
          900: '#2a1105',
        },
        bright: '#EA580C',
        black: '#796B67',
        danger: colors.red,
        gray: colors.zinc,
        info: colors.blue,
        custom: '#06b6d4',
        success: colors.green,
        warning: colors.amber,
        line: '#CBBFBB',
        light: '#EFE8E5',
        background: '#FAF7F6',
      },
      fontFamily: {
        sans: ['Noto Serif TC', 'playfair', 'URWDIN'],
      },
      typography: {
        DEFAULT: {
          css: {
            'table p': {
              marginTop: '0 !important',
              marginBottom: '0 !important',
              padding: '3px 5px !important',
            },
            th: {
              'background-color': '#e5e7eb',
              border: '1px solid #6b7280',
              'font-weight': '700',
            },
            td: {
              border: '1px solid #6b7280',
              padding: '3px 5px !important',
            },
            'td p': {
              padding: '0px 0px !important',
            },
            p: {
              marginTop: '0.3rem',
              marginBottom: '0.3rem',
            },
          },
        },
      },
      lineClamp: {
        8: '8',
      },
    },
  },
};
