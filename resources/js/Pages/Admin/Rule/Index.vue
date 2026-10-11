<template>
    <AdminLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Manajemen Aturan
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-1">
                        {{ rules.total }} aturan terdaftar dalam basis pengetahuan.
                    </p>
                </div>
                <inertia-link
                    :href="route('admin.rules.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Tambah Aturan
                </inertia-link>
            </div>

            <!-- Filters (debounce pencarian 300ms) -->
            <div class="mb-6">
                <form @submit.prevent="applySearchNow" class="flex flex-col gap-3 sm:flex-row">
                    <TextInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama atau deskripsi..."
                        aria-label="Cari aturan"
                        class="flex-1"
                    />
                    <SelectInput
                        v-model="statusFilter"
                        aria-label="Filter status"
                        class="sm:w-44"
                        :options="statusOptions"
                    />
                    <Button type="submit" variant="secondary">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter
                    </Button>
                </form>
            </div>

            <!-- Rules List -->
            <div v-if="rules.data.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px]">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <SortableHeader label="Nama" column="name" :sort="sort" @sort-change="onSortChange" />
                                <SortableHeader label="Prioritas" column="priority" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kondisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kesimpulan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="rule in rules.data" :key="rule.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm font-medium text-gray-900 dark:text-white max-w-[16rem] truncate"
                                        :title="rule.name"
                                    >
                                        {{ rule.name }}
                                    </div>
                                    <div
                                        v-if="rule.description"
                                        class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-[16rem] truncate"
                                        :title="rule.description"
                                    >
                                        {{ rule.description }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ rule.priority }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ rule.conditions_count }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ rule.conclusions_count }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="[
                                            'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                            rule.is_active
                                                ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                                : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                                        ]"
                                    >
                                        {{ rule.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        <inertia-link
                                            :href="route('admin.rules.show', rule.id)"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                                        >
                                            Detail
                                        </inertia-link>
                                        <inertia-link
                                            :href="route('admin.rules.edit', rule.id)"
                                            class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300"
                                        >
                                            Edit
                                        </inertia-link>
                                        <button
                                            @click="confirmDelete(rule)"
                                            class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination + rentang data + per-page -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <Pagination :links="rules.links" :meta="paginationMeta" />
                </div>
            </div>

            <!-- Empty state: hasil filter vs data benar-benar kosong -->
            <div v-else-if="filtersActive" class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Tidak Ada Hasil
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">
                    Tidak ada aturan yang cocok dengan pencarian atau filter status Anda.
                </p>
                <Button variant="secondary" @click="resetFilters">Reset Filter</Button>
            </div>
            <div v-else class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Belum Ada Aturan
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">
                    Tambahkan aturan untuk membuat sistem pakar dapat melakukan inferensi.
                </p>
                <inertia-link
                    :href="route('admin.rules.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    Tambah Aturan Pertama
                </inertia-link>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="deleteTarget" class="fixed inset-0 z-50 overflow-hidden">
            <div class="absolute inset-0 bg-black/50" @click="deleteTarget = null"></div>
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6">
                    <div class="mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                            Hapus Aturan
                        </h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Aturan <strong>{{ deleteTarget.name }}</strong> akan dihapus.
                            Riwayat diagnosis lama yang pernah menggunakan aturan ini tetap tersimpan.
                        </p>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button
                            @click="deleteTarget = null"
                            class="px-4 py-2 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            @click="confirmDeleteAction"
                            :disabled="isDeleting"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors disabled:opacity-50"
                        >
                            {{ isDeleting ? 'Memproses...' : 'Hapus' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import SortableHeader from '@/components/SortableHeader.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface Rule {
    id: number;
    name: string;
    description: string | null;
    priority: number;
    is_active: boolean;
    conditions_count: number;
    conclusions_count: number;
}

interface PaginatedRules {
    data: Rule[];
    links: PaginationLink[];
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
}

const props = defineProps<{
    rules: PaginatedRules;
    filters: {
        search: string | null;
        is_active: string | null;
    };
    sort: string;
}>();

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: '1', label: 'Aktif' },
    { value: '0', label: 'Nonaktif' },
];

const searchQuery = ref(props.filters.search || '');
const statusFilter = ref(props.filters.is_active || '');
const sort = ref(props.sort);
const deleteTarget = ref<Rule | null>(null);
const isDeleting = ref(false);

const filtersActive = computed(() => Boolean(props.filters.search || props.filters.is_active));

const paginationMeta = computed(() => ({
    from: props.rules.from,
    to: props.rules.to,
    total: props.rules.total,
    perPage: props.rules.per_page,
}));

/** Terapkan filter + sorting; selalu mulai dari halaman pertama. */
const applyFilters = () => {
    router.get(
        route('admin.rules.index'),
        {
            search: searchQuery.value || undefined,
            is_active: statusFilter.value === '' ? undefined : statusFilter.value,
            sort: sort.value === '-priority' ? undefined : sort.value,
            per_page: props.rules.per_page,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Pencarian debounce 300ms agar tidak mengirim request berlebihan.
let searchDebounce: ReturnType<typeof setTimeout> | null = null;
let lastAppliedSearch = searchQuery.value;

watch(searchQuery, (value) => {
    if (searchDebounce !== null) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        searchDebounce = null;
        if (value === lastAppliedSearch) return;
        lastAppliedSearch = value;
        applyFilters();
    }, 300);
});

onUnmounted(() => {
    if (searchDebounce !== null) clearTimeout(searchDebounce);
});

// Filter status langsung diterapkan saat berubah.
watch(statusFilter, () => {
    lastAppliedSearch = searchQuery.value;
    applyFilters();
});

const applySearchNow = () => {
    if (searchDebounce !== null) {
        clearTimeout(searchDebounce);
        searchDebounce = null;
    }
    lastAppliedSearch = searchQuery.value;
    applyFilters();
};

const onSortChange = (value: string) => {
    sort.value = value;
    applyFilters();
};

const resetFilters = () => {
    searchQuery.value = '';
    statusFilter.value = '';
    lastAppliedSearch = '';
    applyFilters();
};

const confirmDelete = (rule: Rule) => {
    deleteTarget.value = rule;
};

const confirmDeleteAction = () => {
    if (!deleteTarget.value) return;

    isDeleting.value = true;
    router.delete(route('admin.rules.destroy', deleteTarget.value.id), {
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>
