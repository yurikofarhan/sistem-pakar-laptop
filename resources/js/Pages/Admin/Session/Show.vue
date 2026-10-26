<template>
    <AdminLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center">
                    <inertia-link
                        :href="route('admin.sessions.index')"
                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 mr-4"
                    >
                        ← Kembali
                    </inertia-link>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Detail Diagnosis
                    </h1>
                </div>
                <StatusBadge :variant="statusVariant(session.status)">
                    {{ session.status }}
                </StatusBadge>
            </div>

            <div class="space-y-6">
                <!-- Pengguna & waktu -->
                <Card>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Pengguna</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Nama</p>
                            <p class="font-medium text-gray-900 dark:text-white">{{ session.user?.name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                            <p class="font-medium text-gray-900 dark:text-white">{{ session.user?.email ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Waktu Diagnosis</p>
                            <p class="font-medium text-gray-900 dark:text-white">{{ formatDate(session.created_at) }}</p>
                        </div>
                    </div>
                </Card>

                <!-- Kriteria yang dipilih -->
                <Card v-if="hasInputFacts">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Kriteria yang Dipilih</h2>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="(value, key) in session.input_facts" :key="key">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ fieldLabel(key) }}</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">{{ formatFactValue(value) }}</dd>
                        </div>
                    </dl>
                </Card>

                <!-- Hasil inferensi -->
                <Card v-if="hasInference">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Hasil Inferensi (Forward Chaining)
                    </h2>
                    <div v-if="inferenceFinalFacts && Object.keys(inferenceFinalFacts).length > 0" class="mb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Fakta akhir &amp; kesimpulan spesifikasi:</p>
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div v-for="(value, key) in inferenceFinalFacts" :key="key">
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ key }}</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white break-words">{{ formatFactValue(value) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Log inferensi:</p>
                    <ul class="space-y-2">
                        <li
                            v-for="(entry, index) in inferenceLog"
                            :key="index"
                            class="bg-gray-50 dark:bg-gray-900/50 rounded-lg px-3 py-2 text-sm"
                        >
                            <span class="font-medium text-gray-900 dark:text-white">{{ entry.rule_name }}</span>
                            <span class="text-gray-500 dark:text-gray-400"> (iterasi {{ index + 1 }})</span>
                        </li>
                        <li v-if="inferenceLog.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                            Tidak ada aturan yang terpicu untuk sesi ini.
                        </li>
                    </ul>
                    <p v-if="typeof session.inference_result?.iterations === 'number'" class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Iterasi: {{ session.inference_result.iterations }}
                    </p>
                </Card>

                <!-- Rekomendasi -->
                <Card>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Rekomendasi</h2>
                    <div v-if="recommendations.length > 0" class="overflow-x-auto">
                        <table class="w-full min-w-[560px]">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rank</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Laptop</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="rec in recommendations" :key="rec.id">
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ rec.rank }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                        {{ rec.laptopSpec
                                            ? `${rec.laptopSpec.brand} ${rec.laptopSpec.model}`
                                            : 'Tidak tersedia' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                        {{ recStatus(rec) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-sm text-gray-500 dark:text-gray-400">Tidak ada rekomendasi disimpan untuk sesi ini.</p>
                </Card>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import StatusBadge from '@/components/StatusBadge.vue';

interface LaptopSpecLite {
    id: number;
    brand: string;
    model: string;
}

interface RecommendationRow {
    id: number;
    rank: number;
    match_reason?: string | null;
    match_details?: {
        status?: string;
        full_match?: boolean;
    } | null;
    laptopSpec?: LaptopSpecLite | null;
}

interface SessionDetail {
    id: number;
    status: string;
    created_at: string;
    user?: { id: number; name: string; email: string } | null;
    input_facts?: Record<string, unknown> | null;
    inference_result?: {
        log?: Array<{ rule_name: string }>;
        final_facts?: Record<string, unknown>;
        iterations?: number;
    } | null;
}

const props = defineProps<{
    session: SessionDetail;
    recommendations: RecommendationRow[];
}>();

const hasInputFacts = computed(() =>
    Boolean(props.session.input_facts && Object.keys(props.session.input_facts).length > 0)
);

const hasInference = computed(() => Boolean(props.session.inference_result));

const inferenceFinalFacts = computed(() => props.session.inference_result?.final_facts ?? null);
const inferenceLog = computed(() => props.session.inference_result?.log ?? []);

const fieldLabel = (key: string): string => key.replace(/_/g, ' ');

const formatFactValue = (value: unknown): string => {
    if (Array.isArray(value)) return value.join(', ');
    if (value === null || value === undefined) return '—';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    return String(value);
};

const statusVariant = (status: string): 'success' | 'neutral' | 'danger' => {
    if (status === 'completed') return 'success';
    if (status === 'failed') return 'danger';
    return 'neutral';
};

const recStatus = (rec: RecommendationRow): string => {
    const details = rec.match_details ?? {};
    if (details.status) return details.status;
    if (details.full_match) return 'sesuai';
    return rec.match_reason || '—';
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
</script>
