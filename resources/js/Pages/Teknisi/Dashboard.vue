<template>
    <AdminLayout>
        <PageHeader title="Dashboard Teknisi" subtitle="Ringkasan pengajuan dan verifikasi spesifikasi laptop.">
            <template #actions>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="card-surface rounded-2xl p-5 shadow-sm">
                <p class="text-sm font-medium text-ink-soft">{{ card.label }}</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-ink">{{ card.value }}</p>
                <p class="mt-1 text-xs text-ink-soft">{{ card.hint }}</p>
            </article>
        </div>

        <Card class="mt-6" :padded="false">
            <div class="flex items-center justify-between gap-4 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-ink">Pengajuan Terbaru</h2>
                    <p class="text-sm text-ink-soft">Spesifikasi yang Anda ajukan</p>
                </div>
                <Button :href="route('teknisi.submissions.index')" variant="ghost">Lihat semua</Button>
            </div>

            <div v-if="recent.length" class="table-scroll border-t border-line">
                <table class="w-full min-w-[560px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Laptop</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Diajukan</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="spec in recent" :key="spec.id">
                            <td class="px-6 py-4 text-sm font-medium text-ink">{{ spec.brand }} {{ spec.model }}</td>
                            <td class="px-6 py-4">
                                <StatusBadge :variant="statusVariant(spec.verification_status)">{{ statusLabel(spec.verification_status) }}</StatusBadge>
                            </td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ formatDate(spec.created_at) }}</td>
                            <td class="px-6 py-4 text-right">
                                <Link :href="route('teknisi.laptops.edit', spec.id)" class="text-sm font-semibold text-primary hover:underline">Edit</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-else title="Belum Ada Pengajuan" description="Ajukan spesifikasi laptop pertama Anda.">
                <template #action>
                    <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
                </template>
            </EmptyState>
        </Card>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';

interface RecentSpec {
    id: number;
    brand: string;
    model: string;
    verification_status: 'pending' | 'verified' | 'rejected';
    created_at: string;
}

const props = defineProps<{
    stats: { my_submissions: number; pending: number; verified: number; need_review: number };
    recent: RecentSpec[];
}>();

const cards = computed(() => [
    { label: 'Pengajuan Saya', value: props.stats.my_submissions, hint: 'Total spesifikasi yang diajukan.' },
    { label: 'Perlu Verifikasi', value: props.stats.need_review, hint: 'Pengajuan teknisi lain.' },
    { label: 'Terverifikasi', value: props.stats.verified, hint: 'Pengajuan Anda yang disetujui.' },
    { label: 'Menunggu', value: props.stats.pending, hint: 'Seluruh pengajuan pending.' },
]);

const statusVariant = (status: string) =>
    status === 'verified' ? 'success' : status === 'rejected' ? 'danger' : 'warning';

const statusLabel = (status: string) =>
    status === 'verified' ? 'Terverifikasi' : status === 'rejected' ? 'Ditolak' : 'Menunggu';

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
