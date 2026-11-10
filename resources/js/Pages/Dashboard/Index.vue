<template>
    <AdminLayout>
        <PageHeader title="Dashboard Admin" subtitle="Ringkasan data dan aktivitas sistem.">
            <template #actions>
                <Button :href="route('admin.sessions.index')" variant="secondary">Riwayat Diagnosis</Button>
                <Button :href="route('admin.laptops.create')" variant="primary">Tambah Laptop</Button>
            </template>
        </PageHeader>

        <!-- Stat cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="card-surface rounded-2xl p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink-soft">{{ card.label }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-ink">{{ card.value }}</p>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="card.tone">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path v-for="(d, index) in card.icon" :key="index" :d="d" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-xs text-ink-soft">{{ card.hint }}</p>
            </article>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <!-- Grafik aktivitas -->
            <Card class="xl:col-span-2">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-ink">Aktivitas Diagnosis</h2>
                        <p class="text-sm text-ink-soft">7 hari terakhir</p>
                    </div>
                    <span class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">
                        {{ totalActivity }} diagnosis
                    </span>
                </div>

                <div class="mt-8 flex h-48 items-end gap-3 sm:gap-4">
                    <div v-for="day in props.activity" :key="day.date" class="flex min-w-0 flex-1 flex-col items-center gap-2">
                        <span class="text-xs font-semibold text-ink">{{ day.count }}</span>
                        <div class="flex w-full flex-1 items-end">
                            <div
                                class="w-full rounded-t-lg bg-primary transition-all hover:bg-primary-hover"
                                :style="{ height: barHeight(day.count) }"
                                :title="`${day.date}: ${day.count} diagnosis`"
                            ></div>
                        </div>
                        <span class="truncate text-xs text-ink-soft">{{ day.label }}</span>
                    </div>
                </div>
            </Card>

            <!-- Ringkasan status spesifikasi -->
            <Card>
                <h2 class="text-base font-semibold text-ink">Status Spesifikasi</h2>
                <p class="text-sm text-ink-soft">Verifikasi katalog laptop</p>

                <div class="mt-6 space-y-4">
                    <div v-for="row in specRows" :key="row.label">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-ink">{{ row.label }}</span>
                            <span class="text-ink-soft">{{ row.value }} laptop ({{ percentage(row.value) }})</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-canvas dark:bg-[#334e68]">
                            <div class="h-full rounded-full" :class="row.color" :style="{ width: percentage(row.value) }"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 rounded-xl bg-canvas p-4 dark:bg-[#334e68]">
                    <p class="text-sm font-medium text-ink">Hanya spesifikasi terverifikasi</p>
                    <p class="mt-1 text-xs leading-relaxed text-ink-soft">
                        Laptop berstatus terverifikasi yang dipakai untuk rekomendasi diagnosis baru.
                    </p>
                </div>
            </Card>
        </div>

        <!-- Aktivitas terbaru -->
        <Card class="mt-6" :padded="false">
            <div class="flex items-center justify-between gap-4 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-ink">Diagnosis Terbaru</h2>
                    <p class="text-sm text-ink-soft">5 konsultasi terakhir pengguna</p>
                </div>
                <Button :href="route('admin.sessions.index')" variant="ghost">Lihat semua</Button>
            </div>

            <div v-if="recentSessions.length > 0" class="table-scroll border-t border-line">
                <table class="w-full min-w-[640px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Pengguna</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Rekomendasi</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-muted">Tanggal</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="session in recentSessions" :key="session.id" class="hover:bg-canvas/60 dark:hover:bg-[#2c455f]">
                            <td class="px-6 py-4 text-sm font-medium text-ink">{{ session.user?.name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-ink-soft">
                                {{ session.laptop_spec ? `${session.laptop_spec.brand} ${session.laptop_spec.model}` : 'Belum ada' }}
                            </td>
                            <td class="px-6 py-4">
                                <StatusBadge :variant="session.status === 'completed' ? 'success' : 'warning'">
                                    {{ session.status === 'completed' ? 'Selesai' : session.status }}
                                </StatusBadge>
                            </td>
                            <td class="px-6 py-4 text-sm text-ink-soft">{{ formatDate(session.created_at) }}</td>
                            <td class="px-6 py-4 text-right">
                                <Link :href="route('admin.sessions.show', session.id)" class="text-sm font-semibold text-primary hover:underline">
                                    Detail
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState v-else title="Belum Ada Diagnosis" description="Belum ada konsultasi yang tercatat." />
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

interface DashboardStats {
    laptops: number;
    active_rules: number;
    total_sessions: number;
    completed_sessions: number;
    users_count: number;
}

interface ActivityDay {
    date: string;
    label: string;
    count: number;
}

interface RecentSession {
    id: number;
    status: string;
    created_at: string;
    user?: { name: string } | null;
    laptop_spec?: { brand: string; model: string } | null;
}

const props = defineProps<{
    stats: DashboardStats;
    activity: ActivityDay[];
    specStatus: { verified: number; pending: number; rejected: number };
    recentSessions: RecentSession[];
}>();

const cards = computed(() => [
    {
        label: 'Total Laptop',
        value: props.stats.laptops,
        hint: 'Laptop aktif di katalog.',
        tone: 'bg-primary-soft text-primary',
        icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'],
    },
    {
        label: 'Total Rule',
        value: props.stats.active_rules,
        hint: 'Rule yang ikut inferensi.',
        tone: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        icon: ['M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2', 'M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2', 'M9 12h6M9 16h6'],
    },
    {
        label: 'Total Pengguna',
        value: props.stats.users_count,
        hint: 'Akun terdaftar di sistem.',
        tone: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        icon: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    },
    {
        label: 'Total Diagnosis',
        value: props.stats.total_sessions,
        hint: `${props.stats.completed_sessions} selesai.`,
        tone: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        icon: ['M12 8v4l3 3', 'M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9Z'],
    },
]);

const totalActivity = computed(() => props.activity.reduce((sum, day) => sum + day.count, 0));
const maxActivity = computed(() => Math.max(1, ...props.activity.map((day) => day.count)));

const barHeight = (count: number) => {
    if (count === 0) return '2px'; // Minimal visible
    const containerHeight = 192; // h-48 = 192px
    const heightPx = Math.max(12, (count / maxActivity.value) * containerHeight);
    return `${heightPx}px`;
};

const specRows = computed(() => [
    { label: 'Verified', value: props.specStatus.verified, color: 'bg-green-500' },
    { label: 'Pending', value: props.specStatus.pending, color: 'bg-amber-500' },
    { label: 'Rejected', value: props.specStatus.rejected, color: 'bg-red-500' },
]);

const percentage = (value: number) => {
    const total = props.specStatus.verified + props.specStatus.pending + props.specStatus.rejected;
    return total === 0 ? '0%' : `${Math.round((value / total) * 100)}%`;
};

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
