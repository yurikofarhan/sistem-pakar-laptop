<template>
    <AdminLayout>
        <PageHeader title="Spesifikasi Laptop" :subtitle="`${specs.total} spesifikasi terdaftar.`">
            <template #actions>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </PageHeader>

        <Card class="mb-6">
            <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
                <TextInput v-model="search" type="text" placeholder="Cari brand, model, atau processor..." class="flex-1" aria-label="Cari spesifikasi" />
                <SelectInput v-model="status" :options="statusOptions" class="sm:w-48" aria-label="Filter status" />
                <Button type="submit" variant="secondary">Cari</Button>
            </form>
        </Card>

        <Card v-if="specs.data.length" :padded="false">
            <div class="table-scroll">
                <table class="w-full min-w-[760px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Laptop</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Processor</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">RAM / Storage</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Pengaju</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="spec in specs.data" :key="spec.id" class="hover:bg-canvas/60 dark:hover:bg-[#2c455f]">
                            <td class="px-6 py-4 text-sm font-medium text-ink">{{ spec.brand }} {{ spec.model }}</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ spec.processor }}</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ spec.ram_gb }} GB / {{ spec.storage_gb }} GB</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ spec.submittedBy?.name ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <StatusBadge :variant="statusVariant(spec.verification_status)">{{ statusLabel(spec.verification_status) }}</StatusBadge>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <Link
                                    v-if="canManageAll || spec.submitted_by === currentUserId"
                                    :href="route('teknisi.laptops.edit', spec.id)"
                                    class="text-sm font-semibold text-primary hover:underline"
                                >
                                    Edit
                                </Link>
                                <span v-else class="text-xs text-muted">Milik teknisi lain</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-6 py-4">
                <Pagination :links="specs.links" :meta="paginationMeta" />
            </div>
        </Card>

        <EmptyState v-else title="Tidak Ada Spesifikasi" description="Belum ada data yang cocok dengan pencarian Anda.">
            <template #action>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </EmptyState>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface Spec {
    id: number;
    brand: string;
    model: string;
    processor: string;
    ram_gb: number;
    storage_gb: number;
    verification_status: 'pending' | 'verified' | 'rejected';
    submitted_by?: number | null;
    submittedBy?: { name: string } | null;
}

const props = defineProps<{
    specs: {
        data: Spec[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
        per_page: number;
    };
    filters: { search: string | null; status: string | null };
    canManageAll: boolean;
    currentUserId: number;
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'pending', label: 'Menunggu' },
    { value: 'verified', label: 'Terverifikasi' },
    { value: 'rejected', label: 'Ditolak' },
];

const paginationMeta = computed(() => ({
    from: props.specs.from,
    to: props.specs.to,
    total: props.specs.total,
    perPage: props.specs.per_page,
}));

const applyFilters = () => {
    router.get(route('teknisi.laptops.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const statusVariant = (value: string) =>
    value === 'verified' ? 'success' : value === 'rejected' ? 'danger' : 'warning';

const statusLabel = (value: string) =>
    value === 'verified' ? 'Terverifikasi' : value === 'rejected' ? 'Ditolak' : 'Menunggu';
</script>
