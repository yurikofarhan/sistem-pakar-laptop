<template>
    <AdminLayout>
        <PageHeader title="Dashboard Teknisi" subtitle="Kelola spesifikasi laptop dan proses verifikasi.">
            <template #actions>
                <Button :href="route('teknisi.laptops.create')" variant="primary">Tambah Spesifikasi</Button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article v-for="card in cards" :key="card.label" class="card-surface rounded-2xl p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink-soft">{{ card.label }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-ink">{{ card.value }}</p>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="card.tone">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path v-for="(d, i) in card.icon" :key="i" :d="d" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-xs text-ink-soft">{{ card.hint }}</p>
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
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Tanggal</th>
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
    {
        label: 'Pengajuan Saya',
        value: props.stats.my_submissions,
        hint: 'Total spesifikasi yang diajukan.',
        tone: 'bg-primary-soft text-primary',
        icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'],
    },
    {
        label: 'Perlu Verifikasi',
        value: props.stats.need_review,
        hint: 'Pengajuan teknisi lain.',
        tone: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        icon: ['M12 9v4', 'M12 17h.01', 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z'],
    },
    {
        label: 'Terverifikasi',
        value: props.stats.verified,
        hint: 'Pengajuan Anda yang disetujui.',
        tone: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        icon: ['M12 3 4 6v6c0 5 3.4 8.5 8 9 4.6-.5 8-4 8-9V6l-8-3Z', 'M9 12l2 2 4-4'],
    },
    {
        label: 'Perlu Persetujuan Admin',
        value: props.stats.pending,
        hint: 'Menunggu admin meninjau pengajuan.',
        tone: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        icon: ['M12 8v4l3 3', 'M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9Z'],
    },
]);

const statusVariant = (status: string) =>
    status === 'verified' ? 'success' : status === 'rejected' ? 'danger' : 'warning';

const statusLabel = (status: string) =>
    status === 'verified' ? 'Terverifikasi' : status === 'rejected' ? 'Ditolak' : 'Menunggu';

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
