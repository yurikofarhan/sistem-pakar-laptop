<template>
    <AdminLayout>
        <div>
            <PageHeader title="Detail Diagnosis" subtitle="Informasi sesi konsultasi, hasil inferensi, dan rekomendasi.">
                <template #actions>
                    <StatusBadge :variant="statusVariant(session.status)">
                        {{ session.status }}
                    </StatusBadge>
                    <Link
                        :href="route('admin.sessions.index')"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        <span aria-hidden="true">←</span>
                        Kembali ke riwayat
                    </Link>
                </template>
            </PageHeader>

            <div class="space-y-6">
                <!-- Pengguna & waktu -->
                <Card>
                    <h2 class="text-lg font-semibold text-ink mb-4">Pengguna</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-ink-soft">Nama</p>
                            <p class="font-medium text-ink">{{ session.user?.name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-ink-soft">Email</p>
                            <p class="font-medium text-ink">{{ session.user?.email ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-ink-soft">Waktu Diagnosis</p>
                            <p class="font-medium text-ink">{{ formatDate(session.created_at) }}</p>
                        </div>
                    </div>
                </Card>

                <!-- Kriteria yang dipilih -->
                <Card v-if="hasInputFacts">
                    <h2 class="text-lg font-semibold text-ink mb-4">Kriteria yang Dipilih</h2>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="(value, key) in session.input_facts" :key="key">
                            <dt class="text-sm text-ink-soft">{{ fieldLabel(key) }}</dt>
                            <dd class="font-medium text-ink">{{ formatFactValue(value) }}</dd>
                        </div>
                    </dl>
                </Card>

                <!-- Hasil inferensi -->
                <Card v-if="hasInference">
                    <h2 class="text-lg font-semibold text-ink mb-4">
                        Hasil Inferensi (Forward Chaining)
                    </h2>
                    <div v-if="inferenceFinalFacts && Object.keys(inferenceFinalFacts).length > 0" class="mb-5">
                        <p class="text-sm text-ink-soft mb-2">Fakta akhir &amp; kesimpulan spesifikasi:</p>
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div v-for="(value, key) in inferenceFinalFacts" :key="key">
                                <dt class="text-xs text-ink-soft">{{ key }}</dt>
                                <dd class="text-sm font-medium text-ink break-words">{{ formatFactValue(value) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <p class="text-sm text-ink-soft mb-2">Log inferensi:</p>
                    <ul class="space-y-2">
                        <li
                            v-for="(entry, index) in inferenceLog"
                            :key="index"
                            class="bg-canvas/60 dark:bg-[#1b3047] rounded-lg px-3 py-2 text-sm"
                        >
                            <span class="font-medium text-ink">{{ entry.rule_name }}</span>
                            <span class="text-ink-soft"> (iterasi {{ index + 1 }})</span>
                        </li>
                        <li v-if="inferenceLog.length === 0" class="text-sm text-ink-soft">
                            Tidak ada aturan yang terpicu untuk sesi ini.
                        </li>
                    </ul>
                    <p v-if="typeof session.inference_result?.iterations === 'number'" class="mt-3 text-xs text-ink-soft">
                        Iterasi: {{ session.inference_result.iterations }}
                    </p>
                </Card>

                <!-- Rekomendasi -->
                <Card>
                    <h2 class="text-lg font-semibold text-ink mb-4">Rekomendasi</h2>
                    <div v-if="recommendations.length > 0" class="overflow-x-auto">
                        <table class="w-full min-w-[560px]">
                            <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-ink-soft uppercase tracking-wider">Rank</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-ink-soft uppercase tracking-wider">Laptop</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-ink-soft uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="rec in recommendations" :key="rec.id">
                                    <td class="px-4 py-3 text-sm text-ink-soft">{{ rec.rank }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-ink">
                                        {{ rec.laptopSpec
                                            ? `${rec.laptopSpec.brand} ${rec.laptopSpec.model}`
                                            : 'Tidak tersedia' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-ink-soft">
                                        {{ recStatus(rec) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-sm text-ink-soft">Tidak ada rekomendasi disimpan untuk sesi ini.</p>
                </Card>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { route } from '@/route';
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import PageHeader from '@/components/PageHeader.vue';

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
