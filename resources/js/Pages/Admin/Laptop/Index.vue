<template>
    <AdminLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <PageHeader title="Manajemen Laptop" :subtitle="`${specs.total} laptop terdaftar.`">
                <template #actions>
                    <Button :href="route('admin.laptops.create')" variant="primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Tambah Laptop
                    </Button>
                </template>
            </PageHeader>

            <!-- Search -->
            <div class="mb-6">
                <form @submit.prevent="applySearch">
                    <div class="flex gap-3">
                        <TextInput
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari brand, model, atau processor..."
                            aria-label="Cari laptop"
                            class="flex-1"
                        />
                        <Button type="submit" variant="secondary">Cari</Button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <Card v-if="specs.data.length > 0" :padded="false">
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
                                        {{ formatRupiah(spec.price) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <StatusBadge :variant="spec.is_active ? 'success' : 'neutral'">
                                        {{ spec.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </StatusBadge>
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
                <div
                    v-if="specs.links && specs.links.length > 3"
                    class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-center"
                >
                    <Pagination :links="specs.links" />
                </div>
            </Card>

            <!-- Empty State -->
            <EmptyState
                v-else
                title="Belum Ada Laptop"
                description="Tidak ada laptop yang terdaftar atau sesuai pencarian Anda."
            >
                <template #action>
                    <Button :href="route('admin.laptops.create')" variant="primary">
                        Tambah Laptop Pertama
                    </Button>
                </template>
            </EmptyState>
        </div>

        <!-- Delete Confirmation Modal -->
        <ConfirmModal
            v-if="deleteTarget"
            :show="deleteTarget !== null"
            title="Nonaktifkan Laptop"
            :confirm-label="isDeleting ? 'Memproses...' : 'Nonaktifkan'"
            cancel-label="Batal"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDeleteAction"
            @cancel="deleteTarget = null"
        >
            Laptop <strong>{{ deleteTarget.brand }} {{ deleteTarget.model }}</strong> akan dinonaktifkan.
            Tidak akan muncul di rekomendasi baru, tapi riwayat diagnosis lama tetap tersimpan.
        </ConfirmModal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';
import { formatRupiah } from '@/utils/format';
import type { PaginationLink } from '@/types/pagination';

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
    links: PaginationLink[];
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
