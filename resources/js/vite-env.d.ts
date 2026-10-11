/// <reference types="vite/client" />

declare module '*.vue' {
    import type { DefineComponent } from 'vue';

    const component: DefineComponent<{}, {}, any>;
    export default component;
}

interface ImportMeta {
    readonly glob: <T = unknown>(pattern: string, options?: { eager?: boolean }) => Record<string, T>;
}

// Helper route() global (lihat resources/js/route.ts + app.ts).
// Tersedia di semua template Vue tanpa import.
declare function route(name: string, param?: string | number): string;
