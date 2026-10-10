/// <reference types="vite/client" />

declare module '*.vue' {
    import type { DefineComponent } from 'vue';

    const component: DefineComponent<{}, {}, any>;
    export default component;
}

interface ImportMeta {
    readonly glob: <T = unknown>(pattern: string, options?: { eager?: boolean }) => Record<string, T>;
}
