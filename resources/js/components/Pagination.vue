<template>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <!-- Rentang data + total hasil -->
        <p v-if="meta" class="text-sm text-ink-soft">
            <template v-if="meta.total > 0">
                Menampilkan {{ meta.from }}–{{ meta.to }} dari {{ meta.total }} data
            </template>
            <template v-else>
                Tidak ada data untuk ditampilkan
            </template>
        </p>
        <div v-else></div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 sm:justify-end">
            <!-- Jumlah baris per halaman (server-side) -->
            <label v-if="meta" class="flex items-center gap-2 text-sm text-ink-soft">
                <span class="whitespace-nowrap">Per halaman</span>
                <select
                    :value="meta.perPage"
                    class="rounded-lg border border-line bg-surface text-sm text-ink px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary"
                    @change="onPerPageChange"
                >
                    <option v-for="option in perPageOptions" :key="option" :value="option">
                        {{ option }}
                    </option>
                </select>
            </label>

            <!-- Navigasi halaman: link Laravel membawa query string aktif
                 (withQueryString), sehingga pencarian/filter/sorting tetap ada. -->
            <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
                <template v-for="(link, index) in links" :key="index">
                    <Link
                        v-if="link.url && !link.active"
                        :href="paginationHref(link.url)"
                        class="px-3 py-1.5 text-sm rounded-lg text-ink-soft hover:bg-canvas dark:hover:bg-[#334e68] focus:outline-none focus:ring-2 focus:ring-primary"
                        :aria-label="accessibleLabel(link.label)"
                        @click="emit('click', link)"
                    >
                        {{ displayLabel(link.label) }}
                    </Link>
                    <span
                        v-else-if="link.active"
                        class="px-3 py-1.5 text-sm rounded-lg bg-primary text-white"
                        aria-current="page"
                        :aria-label="`Halaman ${displayLabel(link.label)}`"
                    >
                        {{ displayLabel(link.label) }}
                    </span>
                    <span
                        v-else
                        class="px-3 py-1 text-sm text-muted dark:text-ink-soft"
                        aria-disabled="true"
                        :aria-label="accessibleLabel(link.label)"
                    >
                        {{ displayLabel(link.label) }}
                    </span>
                </template>
            </nav>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import type { PaginationLink, PaginationMeta } from '@/types/pagination';

// Label dirender sebagai teks (bukan v-html): label paginator Laravel
// hanya angka dan teks terjemahan, tidak berisi HTML.
const props = withDefaults(
    defineProps<{
        links: PaginationLink[];
        /** Rentang data + per-page aktif (opsional; bila kosong hanya link dirender). */
        meta?: PaginationMeta | undefined;
        /** Pilihan jumlah baris per halaman. */
        perPageOptions?: number[];
    }>(),
    {
        meta: undefined,
        perPageOptions: () => [10, 15, 25, 50],
    }
);

const emit = defineEmits<{
    click: [link: PaginationLink];
}>();

const page = usePage();

function displayLabel(label: string): string {
    if (label.includes('Previous')) {
        return '« Prev';
    }

    if (label.includes('Next')) {
        return 'Next »';
    }

    return label;
}

function accessibleLabel(label: string): string {
    if (label.includes('Previous')) {
        return 'Halaman sebelumnya';
    }

    if (label.includes('Next')) {
        return 'Halaman berikutnya';
    }

    return `Halaman ${displayLabel(label)}`;
}

function paginationHref(url: string): string {
    const target = new URL(url, window.location.origin);

    if (target.hostname === window.location.hostname && target.protocol !== window.location.protocol) {
        target.protocol = window.location.protocol;
        target.port = window.location.port;
    }

    return `${target.pathname}${target.search}${target.hash}`;
}

function onPerPageChange(event: Event): void {
    const value = Number((event.target as HTMLSelectElement).value);

    // Pertahankan semua parameter aktif (search/filter/sort); reset halaman ke 1.
    const params = new URLSearchParams(window.location.search);
    params.set('per_page', String(value));
    params.delete('page');

    const path = page.url.split('?')[0] || window.location.pathname;

    router.get(`${path}?${params.toString()}`, undefined, {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>
