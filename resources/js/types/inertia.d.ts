/**
 * Augmentasi tipe props Inertia bersama (HandleInertiaRequests::share()).
 * Tanpa ini `$page.props.auth` bertipe `unknown` di template.
 * Catatan: `export {}` wajib — tanpanya `declare module` di file global
 * menimpa modul '@inertiajs/core' dan merusak tipe '@inertiajs/vue3'.
 */
declare module '@inertiajs/core' {
    interface PageProps {
        auth: {
            user: {
                id: number;
                name: string;
                email: string;
            } | null;
        };
        flash: {
            success: string | null;
            error: string | null;
        };
    }
}

export {};
