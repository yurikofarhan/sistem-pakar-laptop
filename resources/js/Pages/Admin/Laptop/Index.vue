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

            <!-- Search + filter status (debounce pencarian 300ms) -->
            <div class="mb-6">
                <form @submit.prevent="applySearchNow" class="flex flex-col gap-3 sm:flex-row">
                    <TextInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari brand, model, atau processor..."
                        aria-label="Cari laptop"
                        class="flex-1"
                    />
                    <SelectInput
                        v-model="statusFilter"
                        aria-label="Filter status"
                        class="sm:w-44"
                        :options="statusOptions"
                    />
                    <Button type="submit" variant="secondary">Cari</Button>
                </form>
            </div>

            <!-- Table -->
            <Card v-if="specs.data.length > 0" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px]">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <SortableHeader label="Brand & Model" column="brand" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Processor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">RAM</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Storage</th>
                                <SortableHeader label="Harga" column="price" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="spec in specs.data" :key="spec.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm font-medium text-gray-900 dark:text-white max-w-[14rem] truncate"
                                        :title="`${spec.brand} ${spec.model}`"
                                    >
                                        {{ spec.brand }} {{ spec.model }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm text-gray-600 dark:text-gray-400 max-w-[12rem] truncate"
                                        :title="spec.processor"
                                    >
                                        {{ spec.processor }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ spec.ram_gb }} GB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ spec.storage_gb }} GB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white whitespace-nowrap">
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
                                        <button
                                            v-else
                                            @click="confirmActivate(spec)"
                                            class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300"
                                        >
                                            Aktifkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination + rentang data + per-page -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <Pagination :links="specs.links" :meta="paginationMeta" />
                </div>
            </Card>

            <!-- Empty state: hasil filter vs data benar-benar kosong -->
            <EmptyState
                v-else-if="filtersActive"
                title="Tidak Ada Hasil"
                description="Tidak ada laptop yang cocok dengan pencarian atau filter status Anda."
            >
                <template #action>
                    <Button variant="secondary" @click="resetFilters">Reset Filter</Button>
                </template>
            </EmptyState>
            <EmptyState
                v-else
                title="Belum Ada Laptop"
                description="Belum ada laptop yang terdaftar."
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

        <!-- Activate Confirmation Modal -->
        <ConfirmModal
            v-if="activateTarget"
            :show="activateTarget !== null"
            title="Aktifkan Laptop"
            confirm-label="Aktifkan"
            cancel-label="Batal"
            variant="primary"
            :loading="isActivating"
            @confirm="confirmActivateAction"
            @cancel="activateTarget = null"
        >
            Laptop <strong>{{ activateTarget.brand }} {{ activateTarget.model }}</strong> akan diaktifkan kembali
            dan muncul di rekomendasi diagnosis baru.
        </ConfirmModal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import SortableHeader from '@/components/SortableHeader.vue';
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
    from: number | null;
    to: number | null;
    per_page: number;
}

const props = defineProps<{
    specs: PaginatedSpecs;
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
const deleteTarget = ref<LaptopSpec | null>(null);
const isDeleting = ref(false);

const filtersActive = computed(() => Boolean(props.filters.search || props.filters.is_active));

const paginationMeta = computed(() => ({
    from: props.specs.from,
    to: props.specs.to,
    total: props.specs.total,
    perPage: props.specs.per_page,
}));

/** Terapkan filter + sorting; selalu mulai dari halaman pertama. */
const applyFilters = () => {
    router.get(
        route('admin.laptops.index'),
        {
            search: searchQuery.value || undefined,
            is_active: statusFilter.value === '' ? undefined : statusFilter.value,
            sort: sort.value === 'price' ? undefined : sort.value,
            per_page: props.specs.per_page,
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

const activateTarget = ref<LaptopSpec | null>(null);
const isActivating = ref(false);

const confirmActivate = (spec: LaptopSpec) => {
    activateTarget.value = spec;
};

const confirmActivateAction = () => {
    if (!activateTarget.value) return;

    isActivating.value = true;
    router.patch(route('admin.laptops.activate', activateTarget.value.id), {}, {
        onFinish: () => {
            isActivating.value = false;
            activateTarget.value = null;
        },
    });
};
</script>
