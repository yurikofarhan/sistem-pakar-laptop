/**
 * Helper route() ringan pengganti Ziggy.
 *
 * Alasan: project memakai `route('...')` di banyak komponen Vue,
 * tapi Ziggy tidak terpasang (tidak ada di package.json / composer.json,
 * tidak ada directive @routes). Tanpa helper ini browser melempar
 * `TypeError: _ctx.route is not a function`.
 *
 * Helper didaftarkan global di resources/js/app.ts via
 * `app.config.globalProperties.route`, sehingga bisa dipakai di template
 * (`:href="route('login')"`) maupun di <script setup> (via import).
 *
 * Catatan: `route('/')` sengaja didukung (return '/' apa adanya)
 * karena beberapa komponen memanggilnya untuk link "Lihat Situs"/"Batal".
 */
const staticRoutes: Record<string, string> = {
    login: '/login',
    register: '/register',
    logout: '/logout',
    dashboard: '/admin',
    'admin.laptops.index': '/admin/laptops',
    'admin.laptops.create': '/admin/laptops/create',
    'admin.laptops.store': '/admin/laptops',
    'admin.rules.index': '/admin/rules',
    'admin.rules.create': '/admin/rules/create',
    'admin.rules.store': '/admin/rules',
    'admin.users.index': '/admin/users',
    'diagnostic-sessions.index': '/diagnostic-sessions',
    'diagnostic-sessions.create': '/diagnostic-sessions/create',
    'diagnostic-sessions.store': '/diagnostic-sessions',
};

const parametricRoutes: Record<string, (param: string | number) => string> = {
    'admin.laptops.show': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.laptops.edit': (id) => `/admin/laptops/${encodeURIComponent(String(id))}/edit`,
    'admin.laptops.update': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.laptops.destroy': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.rules.show': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.rules.edit': (id) => `/admin/rules/${encodeURIComponent(String(id))}/edit`,
    'admin.rules.update': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.rules.destroy': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.users.role': (id) => `/admin/users/${encodeURIComponent(String(id))}/role`,
    'admin.users.password': (id) => `/admin/users/${encodeURIComponent(String(id))}/password`,
    'diagnostic-sessions.show': (id) => `/diagnostic-sessions/${encodeURIComponent(String(id))}`,
    'diagnostic-sessions.edit': (id) => `/diagnostic-sessions/${encodeURIComponent(String(id))}/edit`,
    'diagnostic-sessions.update': (id) => `/diagnostic-sessions/${encodeURIComponent(String(id))}`,
    'diagnostic-sessions.destroy': (id) => `/diagnostic-sessions/${encodeURIComponent(String(id))}`,
};

export function route(name: string, param?: string | number): string {
    // Dukung pemanggilan route('/') apa adanya.
    if (name.startsWith('/')) {
        return name;
    }

    const builder = parametricRoutes[name];
    if (builder) {
        return builder(param ?? '');
    }

    const url = staticRoutes[name];
    if (url) {
        return url;
    }

    console.warn(`[route] unknown route name: ${name}`);
    return '/';
}
