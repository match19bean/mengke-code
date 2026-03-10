import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { store } from '../store';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { i18nVue } from 'laravel-vue-i18n';
import { createGtm } from '@gtm-support/vue-gtm';

const fallbackAppName = import.meta.env.VITE_APP_NAME ?? 'Laravel';
let appName = fallbackAppName;

createInertiaApp({
  title: (title) => `${title} - ${appName}`,
  resolve: (name) =>
    resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
  setup({ el, App, props, plugin }) {
    const sharedAppName = props?.initialPage?.props?.app?.name;
    appName = sharedAppName ?? appName ?? fallbackAppName;

    if (typeof window !== 'undefined') {
      window.__INERTIA_APP_NAME__ = appName;
    }

    const app = createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(store)
      .use(ZiggyVue)
      .use(i18nVue, {
        lang: 'zh_TW',
        resolve: (lang) => {
          const langs = import.meta.glob('../../lang/*.json', { eager: true });
          return langs[`../../lang/${lang}.json`].default;
        },
      });

    app.use(
      createGtm({
        id: 'GTM-53V9XWL8',
        enabled: true,
        debug: false,
      }),
    );

    app.mount(el);

    app.config.globalProperties.$inertia.on('finish', () => {
      window.dataLayer = window.dataLayer || [];

      window.dataLayer.push({
        event: 'page_view',
        page_path: window.location.pathname,
        page_title: document.title,
        language: 'zh-TW',
        user_logged_in: Boolean(window.Laravel?.user),
        page_type: props?.initialPage?.component || null,
      });
    });
  },
  progress: {
    color: '#4B5563',
  },
});
