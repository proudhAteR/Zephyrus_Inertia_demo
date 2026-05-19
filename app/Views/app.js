import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });

createInertiaApp({
  resolve: name => {
    const page = pages[`./Pages/${name}.vue`];

    if (!page) {
      throw new Error(`Inertia page not found: app/Views/Pages/${name}.vue`);
    }

    return page.default ?? page;
  },

  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el);
  },
});
