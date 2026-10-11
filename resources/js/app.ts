import { createInertiaApp, Link } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent, type VNode } from 'vue';
import { route } from '@/route';
import Toast from '@/components/Toast.vue';

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true }) as Record<string, { default: DefineComponent }>;
        return pages[`./Pages/${name}.vue`];
    },
    // Indikator progres navigasi bawaan Inertia v3 (setupProgress di @inertiajs/core).
    // delay 250ms agar tidak berkedip pada navigasi cepat; warna indigo terlihat
    // pada Light dan Dark; selesai/reset otomatis oleh event inertia:finish.
    progress: {
        delay: 250,
        color: '#6366f1',
        includeCSS: true,
        showSpinner: false,
    },
    setup({ el, App, props, plugin }) {
        // Toast flash dirender global (sibling halaman) sehingga berlaku untuk
        // halaman mahasiswa maupun admin tanpa duplikasi per layout.
        const app = createApp({
            render: (): VNode[] => [h(App as DefineComponent, props), h(Toast)],
        });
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
