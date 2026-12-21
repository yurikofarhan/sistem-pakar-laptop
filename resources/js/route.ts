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
    'admin.questions.index': '/admin/questions',
    'admin.rules.index': '/admin/rules',
    'admin.rules.create': '/admin/rules/create',
    'admin.rules.store': '/admin/rules',
    'admin.simulation.index': '/admin/simulation',
    'admin.simulation.run': '/admin/simulation/run',
    'admin.kb-validation.index': '/admin/kb-validation',
    'admin.access-guide': '/admin/access-guide',
    'admin.laptop-guide': '/admin/laptop-guide',
    'admin.rule-guide': '/admin/rule-guide',
    'admin.consultation-guide': '/admin/consultation-guide',
    'admin.users.index': '/admin/users',
    'admin.users.create': '/admin/users/create',
    'admin.users.store': '/admin/users',
    'admin.sessions.index': '/admin/sessions',
    'teknisi.dashboard': '/teknisi',
    'teknisi.laptops.index': '/teknisi/laptops',
    'teknisi.laptops.create': '/teknisi/laptops/create',
    'teknisi.laptops.store': '/teknisi/laptops',
    'teknisi.submissions.index': '/teknisi/submissions',
    'admin.verifications.index': '/admin/verifications',
    'teknisi.verifications.history': '/teknisi/verification-history',
    'teknisi.guide': '/teknisi/guide',
    'diagnostic-sessions.index': '/diagnostic-sessions',
    'diagnostic-sessions.create': '/diagnostic-sessions/create',
    'diagnostic-sessions.store': '/diagnostic-sessions',
    'profile.edit': '/profile',
    'profile.update': '/profile',
    'profile.password': '/profile/password',
};

const parametricRoutes: Record<string, (...params: Array<string | number>) => string> = {
    'admin.laptops.show': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.laptops.edit': (id) => `/admin/laptops/${encodeURIComponent(String(id))}/edit`,
    'admin.laptops.update': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.laptops.destroy': (id) => `/admin/laptops/${encodeURIComponent(String(id))}`,
    'admin.laptops.activate': (id) => `/admin/laptops/${encodeURIComponent(String(id))}/activate`,
    'admin.questions.show': (id) => `/admin/questions/${encodeURIComponent(String(id))}`,
    'admin.questions.edit': (id) => `/admin/questions/${encodeURIComponent(String(id))}/edit`,
    'admin.questions.update': (id) => `/admin/questions/${encodeURIComponent(String(id))}`,
    'admin.questions.options.edit': (questionId, optionId) => `/admin/questions/${encodeURIComponent(String(questionId))}/options/${encodeURIComponent(String(optionId))}/edit`,
    'admin.questions.options.update': (questionId, optionId) => `/admin/questions/${encodeURIComponent(String(questionId))}/options/${encodeURIComponent(String(optionId))}`,
    'admin.sessions.show': (id) => `/admin/sessions/${encodeURIComponent(String(id))}`,
    'admin.rules.show': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.rules.edit': (id) => `/admin/rules/${encodeURIComponent(String(id))}/edit`,
    'admin.rules.update': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.rules.destroy': (id) => `/admin/rules/${encodeURIComponent(String(id))}`,
    'admin.users.role': (id) => `/admin/users/${encodeURIComponent(String(id))}/role`,
    'admin.users.password': (id) => `/admin/users/${encodeURIComponent(String(id))}/password`,
    'diagnostic-sessions.show': (id) => `/diagnostic-sessions/${encodeURIComponent(String(id))}`,
    'teknisi.laptops.edit': (id) => `/teknisi/laptops/${encodeURIComponent(String(id))}/edit`,
    'teknisi.laptops.update': (id) => `/teknisi/laptops/${encodeURIComponent(String(id))}`,
    'teknisi.laptops.destroy': (id) => `/teknisi/laptops/${encodeURIComponent(String(id))}`,
    'admin.verifications.approve': (id) => `/admin/verifications/${encodeURIComponent(String(id))}/approve`,
    'admin.verifications.reject': (id) => `/admin/verifications/${encodeURIComponent(String(id))}/reject`,
};

export function route(name: string, ...params: Array<string | number>): string {
    // Dukung pemanggilan route('/') apa adanya.
    if (name.startsWith('/')) {
        return name;
    }

    const builder = parametricRoutes[name];
    if (builder) {
        return builder(...(params.length > 0 ? params : ['']));
    }

    const url = staticRoutes[name];
    if (url) {
        return url;
    }

    console.warn(`[route] unknown route name: ${name}`);
    return '/';
}
