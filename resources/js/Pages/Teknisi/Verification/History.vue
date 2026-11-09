<template>
    <AdminLayout>
        <PageHeader title="Riwayat Pengajuan" subtitle="Status dan catatan admin untuk spesifikasi yang Anda ajukan." />

        <Card v-if="verifications.data.length" :padded="false">
            <div class="table-scroll">
                <table class="w-full min-w-[720px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Laptop</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Pengaju</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Peninjau</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Catatan</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="row in verifications.data" :key="row.id">
                            <td class="px-6 py-4 text-sm font-medium text-ink">
                                {{ row.laptop_spec ? `${row.laptop_spec.brand} ${row.laptop_spec.model}` : '—' }}
                            </td>
                            <td class="px-6 py-4">
                                <StatusBadge :variant="statusVariant(row.status)">{{ statusLabel(row.status) }}</StatusBadge>
                            </td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ row.submitter?.name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ row.reviewer?.name ?? '—' }}</td>
                            <td class="max-w-[16rem] truncate px-6 py-4 text-sm text-ink-soft" :title="row.note ?? ''">{{ row.note ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ formatDate(row.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-6 py-4">
                <Pagination :links="verifications.links" :meta="paginationMeta" />
            </div>
        </Card>

        <EmptyState v-else title="Belum Ada Pengajuan" description="Riwayat status dan catatan admin akan muncul setelah Anda mengajukan spesifikasi." />
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { PaginationLink } from '@/types/pagination';

interface Verification {
    id: number;
    status: 'pending' | 'approved' | 'rejected';
    note: string | null;
    created_at: string;
    laptop_spec?: { brand: string; model: string } | null;
    submitter?: { name: string } | null;
    reviewer?: { name: string } | null;
}

const props = defineProps<{
    verifications: {
        data: Verification[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
        per_page: number;
    };
}>();

const paginationMeta = computed(() => ({
    from: props.verifications.from,
    to: props.verifications.to,
    total: props.verifications.total,
    perPage: props.verifications.per_page,
}));

const statusVariant = (value: string) =>
    value === 'approved' ? 'success' : value === 'rejected' ? 'danger' : 'warning';

const statusLabel = (value: string) =>
    value === 'approved' ? 'Disetujui' : value === 'rejected' ? 'Ditolak' : 'Menunggu';

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
