<template>
    <AdminLayout>
        <PageHeader title="Pengajuan Verifikasi" subtitle="Spesifikasi yang Anda ajukan beserta statusnya.">
            <template #actions>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </PageHeader>

        <Card v-if="specs.data.length" :padded="false">
            <div class="table-scroll">
                <table class="w-full min-w-[680px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Laptop</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Catatan</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Diajukan</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="spec in specs.data" :key="spec.id">
                            <td class="px-6 py-4 text-sm font-medium text-ink">{{ spec.brand }} {{ spec.model }}</td>
                            <td class="px-6 py-4">
                                <StatusBadge :variant="statusVariant(spec.verification_status)">{{ statusLabel(spec.verification_status) }}</StatusBadge>
                            </td>
                            <td class="max-w-[16rem] truncate px-6 py-4 text-sm text-ink-soft" :title="spec.verification_note ?? ''">
                                {{ spec.verification_note ?? '—' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ formatDate(spec.created_at) }}</td>
                            <td class="px-6 py-4 text-right">
                                <div v-if="spec.verification_status === 'rejected'" class="flex justify-end">
                                    <Link
                                        :href="route('teknisi.laptops.edit', spec.id)"
                                        class="text-sm font-semibold text-primary hover:underline"
                                    >
                                        Perbaiki & Ajukan Ulang
                                    </Link>
                                </div>
                                <div v-else-if="spec.verification_status === 'pending'" class="flex items-center justify-end gap-3">
                                    <Link
                                        :href="route('teknisi.laptops.edit', spec.id)"
                                        class="text-sm font-semibold text-primary hover:underline"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="text-sm font-semibold text-red-600 hover:underline dark:text-red-400"
                                        @click="deleteTarget = spec"
                                    >
                                        Hapus
                                    </button>
                                </div>
                                <span v-else class="text-xs text-muted">Tidak ada tindakan</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-6 py-4">
                <Pagination :links="specs.links" :meta="paginationMeta" />
            </div>
        </Card>

        <EmptyState v-else title="Belum Ada Pengajuan" description="Ajukan spesifikasi laptop pertama Anda untuk diverifikasi.">
            <template #action>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </EmptyState>

        <ConfirmModal
            v-if="deleteTarget"
            :show="deleteTarget !== null"
            title="Hapus Pengajuan"
            :confirm-label="isDeleting ? 'Memproses...' : 'Hapus'"
            cancel-label="Batal"
            variant="danger"
            :loading="isDeleting"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        >
            Pengajuan <strong class="text-ink">{{ deleteTarget.brand }} {{ deleteTarget.model }}</strong>
            akan dihapus permanen beserta riwayat verifikasinya.
        </ConfirmModal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { PaginationLink } from '@/types/pagination';

interface Spec {
    id: number;
    brand: string;
    model: string;
    verification_status: 'pending' | 'verified' | 'rejected';
    verification_note: string | null;
    created_at: string;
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
}>();

const paginationMeta = computed(() => ({
    from: props.specs.from,
    to: props.specs.to,
    total: props.specs.total,
    perPage: props.specs.per_page,
}));

const deleteTarget = ref<Spec | null>(null);
const isDeleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;

    isDeleting.value = true;
    router.delete(route('teknisi.laptops.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const statusVariant = (value: string) =>
    value === 'verified' ? 'success' : value === 'rejected' ? 'danger' : 'warning';

const statusLabel = (value: string) =>
    value === 'verified' ? 'Terverifikasi' : value === 'rejected' ? 'Ditolak' : 'Menunggu';

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
