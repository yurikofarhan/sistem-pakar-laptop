import { createInertiaApp, Link } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent } from 'vue';
import { route } from '@/route';

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true }) as Record<string, { default: DefineComponent }>;
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App as DefineComponent, props) });
        app.use(plugin);
        // Komponen Link Inertia, termasuk alias <inertia-link> yang dipakai di template.
        app.component('Link', Link);
        app.component('InertiaLink', Link);
        // Helper route() global Pengganti Ziggy (lihat resources/js/route.ts).
        // Bisa dipakai langsung di template tanpa import.
        app.config.globalProperties.route = route;
        app.mount(el as HTMLElement);
    },
});
