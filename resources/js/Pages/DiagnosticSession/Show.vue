<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Header -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="px-6 py-8 border-b border-gray-200 dark:border-gray-700">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
                        Hasil Diagnosa
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        Diagnosa selesai. Berikut adalah rekomendasi laptop yang paling cocok untuk Anda.
                    </p>
                </div>

                <!-- Summary -->
                <div class="px-6 py-6 bg-gray-50 dark:bg-gray-900/50">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Ringkasan Kebutuhan Anda
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        <div v-if="formatFactValue('brand')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Merek</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('brand') }}
                            </p>
                        </div>
                        <div v-if="formatFactValue('processor')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Processor</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('processor') }}
                            </p>
                        </div>
                        <div v-if="formatFactValue('ram_gb')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">RAM</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('ram_gb') }} GB
                            </p>
                        </div>
                        <div v-if="formatFactValue('storage_gb')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Penyimpanan</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('storage_gb') }} GB
                            </p>
                        </div>
                        <div v-if="formatFactValue('usage')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Kebutuhan Utama</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('usage') }}
                            </p>
                        </div>
                        <div v-if="formatFactValue('budget_range')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Anggaran</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatBudget(formatFactValue('budget_range')) }}
                            </p>
                        </div>
                        <div v-if="formatFactValue('portability')">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Portabilitas</p>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ formatFactValue('portability') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recommendations -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-6 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                        Rekomendasi Laptop
                    </h2>
                    <p v-if="isCompromise" class="mt-2 text-sm text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg px-4 py-3">
                        Rekomendasi ini adalah alternatif dengan kompromi spesifikasi.
                    </p>
                </div>

                <div v-if="recommendations.length > 0" class="p-6">
                    <div
                        v-for="(recommendation, index) in recommendations"
                        :key="recommendation.id"
                        class="mb-6 last:mb-0 p-5 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700"
                    >
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center">
                                <span class="flex items-center justify-center w-10 h-10 bg-indigo-100 dark:bg-indigo-900 rounded-full text-indigo-700 dark:text-indigo-300 font-bold text-lg mr-4">
                                    {{ index + 1 }}
                                </span>
                                <div>
                                    <h3 v-if="recommendation.laptopSpec" class="text-lg font-semibold text-gray-900 dark:text-white">
                                        {{ recommendation.laptopSpec.model }}
                                        <span v-if="recommendation.laptopSpec.brand" class="text-gray-500 dark:text-gray-400">({{ recommendation.laptopSpec.brand }})</span>
                                    </h3>
                                    <h3 v-else class="text-lg font-semibold text-red-600 dark:text-red-400">
                                        Data laptop tidak tersedia (ID: {{ recommendation.laptop_spec_id }})
                                    </h3>
                                    <p v-if="recommendation.laptopSpec?.price" class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1">
                                        Rp{{ formatPrice(recommendation.laptopSpec.price) }}
                                    </p>
                                    <p v-else class="text-sm font-medium text-red-600 dark:text-red-400 mt-1">
                                        Harga tidak tersedia
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div
                                    v-if="recommendationStatus(recommendation) === 'sesuai'"
                                    class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200"
                                >
                                    Memenuhi persyaratan
                                </div>
                                <div
                                    v-else
                                    class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200"
                                >
                                    Alternatif
                                </div>
                            </div>
                        </div>

                        <!-- Specifications -->
                        <div v-if="recommendation.laptopSpec" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Processor</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ recommendation.laptopSpec.processor || 'Tidak tersedia' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">RAM</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ recommendation.laptopSpec.ram_gb != null ? `${recommendation.laptopSpec.ram_gb} GB` : 'Tidak tersedia' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Penyimpanan</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ recommendation.laptopSpec.storage_gb != null ? `${recommendation.laptopSpec.storage_gb} GB SSD` : 'Tidak tersedia' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Berat</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ recommendation.laptopSpec.weight_kg != null ? `${recommendation.laptopSpec.weight_kg} kg` : 'Tidak tersedia' }}
                                </p>
                            </div>
                        </div>
                        <div v-else class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                            <p class="text-sm text-red-600 dark:text-red-400">
                                Spesifikasi tidak dapat ditampilkan karena data laptop tidak ditemukan.
                            </p>
                        </div>

                        <!-- Match Reason -->
                        <div v-if="recommendation.match_reason" class="bg-white dark:bg-gray-800 p-4 rounded-lg">
                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Alasan Rekomendasi
                            </h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                {{ recommendation.match_reason }}
                            </p>
                        </div>

                        <!-- Unmet requirements -->
                        <div v-if="recommendationUnmet(recommendation).length > 0" class="mt-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4 rounded-lg">
                            <h4 class="text-sm font-semibold text-amber-800 dark:text-amber-200 mb-2">
                                Persyaratan yang belum terpenuhi
                            </h4>
                            <ul class="list-disc list-inside text-sm text-amber-700 dark:text-amber-300 space-y-1">
                                <li v-for="(item, idx) in recommendationUnmet(recommendation)" :key="idx">
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- No Recommendations -->
                <div v-else class="p-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                        Tidak Ada Rekomendasi
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400">
                        Tidak ada laptop dalam anggaran yang dipilih. Coba ubah preferensi atau anggaran Anda.
                    </p>
                    <div class="mt-6">
                        <inertia-link
                            :href="route('diagnostic-sessions.create')"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Coba Lagi
                        </inertia-link>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-6 flex items-center justify-between">
                <inertia-link
                    :href="route('diagnostic-sessions.index')"
                    class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                >
                    Kembali ke Riwayat
                </inertia-link>
                <button
                    @click="startNewDiagnostic"
                    class="px-6 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                >
                    Mulai Diagnosa Baru
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import type { DiagnosticSession } from '@/types/diagnostic-session';

const props = defineProps<{
    session: DiagnosticSession;
    // Controller selalu mengirim array (boleh kosong) — bukan opsional.
    recommendations: Array<{
        id: number;
        laptop_spec_id: number;
        laptopSpec?: {
            id: number;
            brand: string;
            model: string;
            price: string;
            processor: string;
            ram_gb: number;
            storage_gb: number;
            weight_kg: string;
        } | null;
        match_score?: number | string | null;
        match_reason: string;
        match_details?: {
            status?: string;
            full_match?: boolean;
            unmet?: string[];
            matches?: string[];
        } | null;
    }>;
    hasFullMatch?: boolean;
    isCompromise?: boolean;
}>();

const recommendationStatus = (recommendation: NonNullable<typeof props.recommendations>[number]): string => {
    const details = recommendation.match_details ?? null;
    if (details && typeof details.status === 'string' && details.status !== '') {
        return details.status;
    }
    if (details?.full_match === true) {
        return 'sesuai';
    }
    return 'alternatif';
};

const recommendationUnmet = (recommendation: NonNullable<typeof props.recommendations>[number]): string[] => {
    const details = recommendation.match_details ?? null;
    if (details && Array.isArray(details.unmet)) {
        return details.unmet;
    }
    return [];
};

const formatFactValue = (key: string): string | null => {
    if (!props.session.input_facts) return null;
    const facts = props.session.input_facts as Record<string, any>;
    return facts[key] ?? null;
};

// Format budget_range mentah ("< 10000000", "10000000 - 15000000", "> 15000000")
// menjadi label Rupiah yang mudah dibaca.
const formatBudget = (raw: string | null): string => {
    if (!raw) return 'Tidak tersedia';
    const trimmed = raw.trim();
    if (trimmed.startsWith('<')) {
        return `< Rp${formatPrice(trimmed.slice(1).trim())}`;
    }
    if (trimmed.startsWith('>')) {
        return `> Rp${formatPrice(trimmed.slice(1).trim())}`;
    }
    const parts = trimmed.split('-').map((p) => p.trim()).filter(Boolean);
    if (parts.length === 2) {
        return `Rp${formatPrice(parts[0])} - Rp${formatPrice(parts[1])}`;
    }
    return trimmed;
};

const formatPrice = (price: string | number | null): string => {
    if (price === null || price === undefined || price === '') return 'Tidak tersedia';
    const numPrice = typeof price === 'string' ? parseFloat(price) : price;
    if (Number.isNaN(numPrice)) return 'Tidak tersedia';
    return numPrice.toLocaleString('id-ID');
};

const startNewDiagnostic = () => {
    router.visit(route('diagnostic-sessions.create'));
};
</script>
