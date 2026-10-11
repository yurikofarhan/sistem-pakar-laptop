<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                    Riwayat Diagnosa
                </h1>
                <inertia-link
                    :href="route('diagnostic-sessions.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Mulai Diagnosa Baru
                </inertia-link>
            </div>

            <!-- Pencarian kebutuhan + filter status (debounce 300ms) -->
            <div class="mb-6">
                <form @submit.prevent="applySearchNow" class="flex flex-col gap-3 sm:flex-row">
                    <TextInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari kebutuhan (kuliah, gaming, programming...)"
                        aria-label="Cari riwayat diagnosa"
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

            <div v-if="sessions.data.length > 0" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[840px]">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <SortableHeader label="Tanggal" column="created_at" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kebutuhan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Hasil</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rekomendasi</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="session in sessions.data" :key="session.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ formatDate(session.created_at) }}
                                    </div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ formatTime(session.created_at) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm text-gray-600 dark:text-gray-300 max-w-[16rem] truncate"
                                        :title="summaryInput(session.input_facts)"
                                    >
                                        {{ summaryInput(session.input_facts) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                            session.status === 'completed' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'
                                        ]"
                                    >
                                        {{ formatStatus(session.status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                            resultStatus(session) === 'sesuai'
                                                ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                                : resultStatus(session) === 'alternatif'
                                                  ? 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200'
                                                  : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'
                                        ]"
                                    >
                                        {{ resultLabel(session) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div
                                        v-if="session.recommendations && session.recommendations.length > 0 && session.recommendations[0].laptopSpec"
                                        class="text-sm text-gray-900 dark:text-white max-w-[14rem] truncate"
                                        :title="`${session.recommendations[0].laptopSpec.model} (${session.recommendations[0].laptopSpec.brand})`"
                                    >
                                        {{ session.recommendations[0].laptopSpec.model }}
                                        <span v-if="session.recommendations[0].laptopSpec.brand" class="text-gray-500 dark:text-gray-400">
                                            ({{ session.recommendations[0].laptopSpec.brand }})
                                        </span>
                                    </div>
                                    <div v-else class="text-sm text-gray-500 dark:text-gray-400">
                                        -
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <inertia-link
                                        :href="route('diagnostic-sessions.show', session.id)"
                                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                                    >
                                        Lihat Detail
                                    </inertia-link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination + rentang data + per-page -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <Pagination :links="sessions.links" :meta="paginationMeta" />
                </div>
            </div>

            <!-- Empty state: hasil filter vs riwayat benar-benar kosong -->
            <div v-else-if="filtersActive" class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Tidak Ada Hasil
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">
                    Tidak ada riwayat yang cocok dengan pencarian atau filter status Anda.
                </p>
                <Button variant="secondary" @click="resetFilters">Reset Filter</Button>
            </div>
            <div v-else class="text-center py-12">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    Belum Ada Riwayat Diagnosa
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">
                    Belum ada diagnosa yang pernah Anda lakukan. Mulai diagnosa pertama Anda sekarang!
                </p>
                <inertia-link
                    :href="route('diagnostic-sessions.create')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Mulai Diagnosa Baru
                </inertia-link>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/Button.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import SortableHeader from '@/components/SortableHeader.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface DiagnosticSession {
    id: number;
    status: string;
    score?: number | null;
    input_facts: Record<string, string> | null;
    created_at: string;
    recommendations: Array<{
        laptopSpec?: {
            id: number;
            brand: string;
            model: string;
        } | null;
        match_details?: {
            status?: string;
            full_match?: boolean;
        } | null;
    }>;
}

interface SessionsResponse {
    data: DiagnosticSession[];
    links: PaginationLink[];
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
}

const props = defineProps<{
    sessions: SessionsResponse;
    filters: {
        search: string | null;
        status: string | null;
    };
    sort: string;
}>();

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'completed', label: 'Selesai' },
    { value: 'pending', label: 'Menunggu' },
    { value: 'failed', label: 'Gagal' },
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

/** Terapkan filter + sorting; selalu mulai dari halaman pertama. */
const applyFilters = () => {
    router.get(
        route('diagnostic-sessions.index'),
        {
            search: searchQuery.value || undefined,
            status: statusFilter.value || undefined,
            sort: sort.value === '-created_at' ? undefined : sort.value,
            per_page: props.sessions.per_page,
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

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};

const formatTime = (dateString: string): string => {
    return new Date(dateString).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatStatus = (status: string): string => {
    const statuses: Record<string, string> = {
        pending: 'Menunggu',
        completed: 'Selesai',
        failed: 'Gagal',
    };
    return statuses[status] || status;
};

const resultStatus = (session: DiagnosticSession): string | null => {
    const recommendations = session.recommendations ?? [];
    if (recommendations.length === 0) {
        return null;
    }
    const hasFull = recommendations.some((rec) =>
        (rec.match_details?.status ?? null) === 'sesuai' || rec.match_details?.full_match === true
    );
    return hasFull ? 'sesuai' : 'alternatif';
};

const resultLabel = (session: DiagnosticSession): string => {
    const status = resultStatus(session);
    if (status === 'sesuai') {
        return 'Memenuhi persyaratan';
    }
    if (status === 'alternatif') {
        return 'Alternatif';
    }
    return '-';
};

const summaryInput = (facts: Record<string, string> | null): string => {
    if (!facts || Object.keys(facts).length === 0) return '-';
    const parts: string[] = [];
    if (facts.usage) parts.push(facts.usage);
    if (facts.ram_gb) parts.push('RAM ' + facts.ram_gb + ' GB');
    if (facts.storage_gb) parts.push('Storage ' + facts.storage_gb + ' GB');
    if (facts.budget_range) parts.push('Rp' + facts.budget_range);
    return parts.length > 0 ? parts.join(' • ') : '-';
};
</script>
