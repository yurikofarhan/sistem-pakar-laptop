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

            <!-- Filters -->
            <div class="mb-6">
                <form @submit.prevent="applyFilters">
                    <div class="flex gap-4">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari nama atau deskripsi..."
                            class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        />
                        <select
                            v-model="statusFilter"
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        >
                            <option value="">Semua Status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <Button type="submit" variant="secondary">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            Filter
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Rules List -->
            <div v-if="rules.data.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nama</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Prioritas</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kondisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kesimpulan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="rule in rules.data" :key="rule.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ rule.name }}
                                    </div>
                                    <div v-if="rule.description" class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        {{ rule.description }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ rule.priority }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ rule.conditions_count }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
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

                <!-- Pagination -->
                <div v-if="rules.links && rules.links.length > 3" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-center gap-1">
                    <template v-for="(link, index) in rules.links" :key="index">
                        <inertia-link
                            v-if="link.url"
                            :href="link.url"
                            class="px-3 py-1 text-sm rounded-md"
                            :class="link.active
                                ? 'bg-indigo-600 text-white'
                                : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700'"
                        >
                            {{ link.label }}
                        </inertia-link>
                        <span
                            v-else
                            class="px-3 py-1 text-sm text-gray-400 dark:text-gray-600"
                        >
                            {{ link.label }}
                        </span>
                    </template>
                </div>
            </div>

            <!-- Empty State -->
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
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';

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
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    total: number;
}

const props = defineProps<{
    rules: PaginatedRules;
    filters: {
        search: string | null;
        is_active: string | null;
    };
}>();

const searchQuery = ref(props.filters.search || '');
const statusFilter = ref(props.filters.is_active || '');
const deleteTarget = ref<Rule | null>(null);
const isDeleting = ref(false);

const applyFilters = () => {
    router.get(
        route('admin.rules.index'),
        {
            search: searchQuery.value || undefined,
            is_active: statusFilter.value || undefined,
        },
        { preserveState: true }
    );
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