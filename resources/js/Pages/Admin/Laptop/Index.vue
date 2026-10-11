<template>
    <AdminLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Manajemen Laptop
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-1">
                        {{ specs.total }} laptop terdaftar.
                    </p>
                </div>
                <inertia-link
                    :href="route('admin.laptops.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Tambah Laptop
                </inertia-link>
            </div>

            <!-- Search -->
            <div class="mb-6">
                <form @submit.prevent="applySearch">
                    <div class="flex gap-4">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari brand, model, atau processor..."
                            class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        />
                        <button
                            type="submit"
                            class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                        >
                            Cari
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div v-if="specs.data.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Brand & Model</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Processor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">RAM</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Storage</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Harga</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="spec in specs.data" :key="spec.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ spec.brand }} {{ spec.model }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ spec.processor }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ spec.ram_gb }} GB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ spec.storage_gb }} GB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        Rp{{ formatPrice(spec.price) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="[
                                            'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                            spec.is_active
                                                ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                                : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                                        ]"
                                    >
                                        {{ spec.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        <inertia-link
                                            :href="route('admin.laptops.show', spec.id)"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                                        >
                                            Detail
                                        </inertia-link>
                                        <inertia-link
                                            :href="route('admin.laptops.edit', spec.id)"
                                            class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300"
                                        >
                                            Edit
                                        </inertia-link>
                                        <button
                                            v-if="spec.is_active"
                                            @click="confirmDelete(spec)"
                                            class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300"
                                        >
                                            Nonaktifkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="specs.links && specs.links.length > 3" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-center gap-1">
                    <template v-for="(link, index) in specs.links" :key="index">
                        <inertia-link
                            v-if="link.url"
                            :href="link.url"
                            class="px-3 py-1 text-sm rounded-md"
                            :class="link.active
                                ? 'bg-indigo-600 text-white'
                                : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700'"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="px-3 py-1 text-sm text-gray-400 dark:text-gray-600"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Belum Ada Laptop
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">
                    Tidak ada laptop yang terdaftar atau sesuai pencarian Anda.
                </p>
                <inertia-link
                    :href="route('admin.laptops.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    Tambah Laptop Pertama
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
                            Nonaktifkan Laptop
                        </h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Laptop <strong>{{ deleteTarget.brand }} {{ deleteTarget.model }}</strong> akan dinonaktifkan.
                            Tidak akan muncul di rekomendasi baru, tapi riwayat diagnosis lama tetap tersimpan.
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
                            {{ isDeleting ? 'Memproses...' : 'Nonaktifkan' }}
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

interface LaptopSpec {
    id: number;
    brand: string;
    model: string;
    price: string;
    processor: string;
    ram_gb: number;
    storage_gb: number;
    is_active: boolean;
}

interface PaginatedSpecs {
    data: LaptopSpec[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    total: number;
}

const props = defineProps<{
    specs: PaginatedSpecs;
    filters: {
        search: string | null;
    };
}>();

const searchQuery = ref(props.filters.search || '');
const deleteTarget = ref<LaptopSpec | null>(null);
const isDeleting = ref(false);

const formatPrice = (price: string | number): string => {
    const numPrice = typeof price === 'string' ? parseFloat(price) : price;
    return numPrice.toLocaleString('id-ID');
};

const applySearch = () => {
    router.get(
        route('admin.laptops.index'),
        { search: searchQuery.value },
        { preserveState: true }
    );
};

const confirmDelete = (spec: LaptopSpec) => {
    deleteTarget.value = spec;
};

const confirmDeleteAction = () => {
    if (!deleteTarget.value) return;

    isDeleting.value = true;
    router.delete(route('admin.laptops.destroy', deleteTarget.value.id), {
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>