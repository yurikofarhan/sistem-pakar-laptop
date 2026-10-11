<template>
    <th
        scope="col"
        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider"
        :aria-sort="ariaSort"
    >
        <button
            type="button"
            class="group inline-flex items-center gap-1 rounded focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @click="toggle"
        >
            <span>{{ label }}</span>
            <svg
                class="w-3 h-3 shrink-0"
                :class="isActive
                    ? 'text-indigo-600 dark:text-indigo-400'
                    : 'text-gray-300 dark:text-gray-600'"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    v-if="direction === 'desc'"
                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"
                />
                <path
                    v-else
                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"
                />
            </svg>
            <span class="sr-only">{{ srHint }}</span>
        </button>
    </th>
</template>

<script setup lang="ts">
import { computed } from 'vue';

/**
 * Header tabel yang bisa diurutkan (sorting server-side).
 *
 * `sort` memakai format whitelist controller: 'kolom' (asc) atau '-kolom' (desc).
 * Klik membalik arah; kolom lain di-reset halaman pertama oleh parent.
 */
const props = defineProps<{
    /** Label header. */
    label: string;
    /** Kunci kolom sorting (harus ada di whitelist backend). */
    column: string;
    /** Sorting aktif saat ini, mis. 'brand' atau '-brand'. */
    sort: string;
}>();

const emit = defineEmits<{
    sortChange: [value: string];
}>();

const activeColumn = computed(() => props.sort.replace(/^-/, ''));

const isActive = computed(() => props.sort !== '' && activeColumn.value === props.column);

const direction = computed<'asc' | 'desc' | null>(() => {
    if (!isActive.value) return null;
    return props.sort.startsWith('-') ? 'desc' : 'asc';
});

const ariaSort = computed<'ascending' | 'descending' | 'none'>(() => {
    if (direction.value === 'asc') return 'ascending';
    if (direction.value === 'desc') return 'descending';
    return 'none';
});

const srHint = computed(() => {
    if (direction.value === 'asc') return `${props.label}: urut naik, klik untuk urut turun`;
    if (direction.value === 'desc') return `${props.label}: urut turun, klik untuk urut naik`;
    return `Urutkan ${props.label}`;
});

function toggle(): void {
    emit('sortChange', direction.value === 'asc' ? `-${props.column}` : props.column);
}
</script>
