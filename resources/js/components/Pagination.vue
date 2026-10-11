<template>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <!-- Rentang data + total hasil -->
        <p v-if="meta" class="text-sm text-gray-600 dark:text-gray-400">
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
            <label v-if="meta" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <span class="whitespace-nowrap">Per halaman</span>
                <select
                    :value="meta.perPage"
                    class="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm text-gray-900 dark:text-white px-2 py-1 focus:outline-none focus:ring-2 focus:ring-indigo-500"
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
                        :href="link.url"
                        class="px-3 py-1 text-sm rounded-md text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        @click="emit('click', link)"
                    >
                        {{ link.label }}
                    </Link>
                    <span
                        v-else-if="link.active"
                        class="px-3 py-1 text-sm rounded-md bg-indigo-600 text-white"
                        aria-current="page"
                    >
                        {{ link.label }}
                    </span>
                    <span
                        v-else
                        class="px-3 py-1 text-sm text-gray-400 dark:text-gray-600"
                        aria-disabled="true"
                    >
                        {{ link.label }}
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
