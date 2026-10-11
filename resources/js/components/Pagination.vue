<template>
    <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Navigasi halaman">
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
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types/pagination';

// Label dirender sebagai teks (bukan v-html): label paginator Laravel
// hanya angka dan teks terjemahan, tidak berisi HTML.
defineProps<{
    links: PaginationLink[];
}>();

const emit = defineEmits<{
    click: [link: PaginationLink];
}>();
</script>
