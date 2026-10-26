<template>
    <AdminLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Riwayat Diagnosis
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400 mt-1">
                        {{ sessions.total }} sesi diagnosis dari seluruh pengguna.
                    </p>
                </div>
            </div>

            <!-- Pencarian + filter status (debounce 300ms) -->
            <div class="mb-6">
                <form @submit.prevent="applySearchNow" class="flex flex-col gap-3 sm:flex-row">
                    <TextInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama, email, atau kebutuhan..."
                        aria-label="Cari sesi diagnosis"
                        class="flex-1"
                    />
                    <SelectInput
                        v-model="statusFilter"
                        aria-label="Filter status"
                        class="sm:w-44"
                        :options="statusOptions"
                    />
                    <Button type="submit" variant="secondary">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter
                    </Button>
                </form>
            </div>

            <!-- Daftar sesi -->
            <Card v-if="sessions.data.length > 0" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px]">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <SortableHeader label="Waktu" column="created_at" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pengguna</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kebutuhan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rekomendasi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="session in sessions.data" :key="session.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                                    {{ formatDate(session.created_at) }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ session.user?.name ?? '—' }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ session.user?.email ?? '' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 dark:text-gray-400 max-w-[12rem] truncate" :title="usageOf(session)">
                                        {{ usageOf(session) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                    {{ session.recommendations_count }}
                                </td>
                                <td class="px-6 py-4">
                                    <StatusBadge :variant="statusVariant(session.status)">
                                        {{ session.status }}
                                    </StatusBadge>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <inertia-link
                                        :href="route('admin.sessions.show', session.id)"
                                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                                    >
                                        Detail
                                    </inertia-link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <Pagination :links="sessions.links" :meta="paginationMeta" />
                </div>
            </Card>

            <!-- Empty state -->
            <EmptyState
                v-else-if="filtersActive"
                title="Tidak Ada Hasil"
                description="Tidak ada sesi yang cocok dengan pencarian atau filter status Anda."
            >
                <template #action>
                    <Button variant="secondary" @click="resetFilters">Reset Filter</Button>
                </template>
            </EmptyState>
            <EmptyState
                v-else
                title="Belum Ada Diagnosis"
                description="Belum ada pengguna yang melakukan diagnosis."
            />
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import SortableHeader from '@/components/SortableHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface SessionRow {
    id: number;
    user_id: number;
    status: string;
    input_facts: Record<string, unknown> | null;
    created_at: string;
    recommendations_count: number;
    user?: { id: number; name: string; email: string } | null;
}

interface PaginatedSessions {
    data: SessionRow[];
    links: PaginationLink[];
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
}

const props = defineProps<{
    sessions: PaginatedSessions;
    filters: {
        search: string | null;
        status: string | null;
    };
    sort: string;
}>();

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'pending', label: 'Pending' },
    { value: 'completed', label: 'Completed' },
    { value: 'failed', label: 'Failed' },
];

const searchQuery = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');
const sort = ref(props.sort);

const filtersActive = computed(() => Boolean(props.filters.search || props.filters.status));

const paginationMeta = computed(() => ({
    from: props.sessions.from,
    to: props.sessions.to,
    total: props.sessions.total,
    perPage: props.sessions.per_page,
}));

const usageOf = (session: SessionRow): string => {
    const usage = session.input_facts?.usage;
    return typeof usage === 'string' ? usage : '—';
};

const statusVariant = (status: string): 'success' | 'neutral' | 'warning' | 'danger' => {
    if (status === 'completed') return 'success';
    if (status === 'failed') return 'danger';
    return 'neutral';
};

const formatDate = (value: string): string => {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const applyFilters = () => {
    router.get(
        route('admin.sessions.index'),
        {
            search: searchQuery.value || undefined,
            status: statusFilter.value === '' ? undefined : statusFilter.value,
            sort: sort.value === '-created_at' ? undefined : sort.value,
            per_page: props.sessions.per_page,
        },
        { preserveState: true, preserveScroll: true }
    );
};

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
</script>
