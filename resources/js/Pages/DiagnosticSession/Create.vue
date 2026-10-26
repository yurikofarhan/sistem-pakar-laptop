<template>
    <AppLayout>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <!-- Header + progres -->
                <div class="px-6 py-8 border-b border-gray-200 dark:border-gray-700">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
                        Konsultasi Kebutuhan Laptop
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        Jawab pertanyaan tentang kebutuhan akademik Anda. Sistem akan menyimpulkan rekomendasi spesifikasi laptop menggunakan metode Forward Chaining.
                    </p>

                    <!-- Indikator progres: Langkah X dari 3 -->
                    <div class="mt-6">
                        <div class="flex items-center justify-between text-sm">
                            <p class="font-medium text-indigo-600 dark:text-indigo-400" aria-live="polite">
                                Langkah {{ step }} dari {{ totalSteps }}
                            </p>
                            <p class="text-gray-500 dark:text-gray-400">
                                {{ steps[step - 1].title }}
                            </p>
                        </div>
                        <ol class="mt-2 flex gap-2" aria-label="Progres langkah konsultasi">
                            <li
                                v-for="(s, index) in steps"
                                :key="s.title"
                                class="flex-1 h-1.5 rounded-full transition-colors"
                                :class="index < step
                                    ? 'bg-indigo-600 dark:bg-indigo-400'
                                    : 'bg-gray-200 dark:bg-gray-700'"
                                :aria-current="index + 1 === step ? 'step' : undefined"
                            >
                                <span class="sr-only">
                                    Langkah {{ index + 1 }}: {{ s.title }}{{ index + 1 === step ? ' (aktif)' : '' }}
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>

                <form @submit.prevent="submitForm" class="px-6 py-8 space-y-8">
                    <!-- Langkah 1: Kebutuhan utama -->
                    <section v-if="step === 1" aria-labelledby="step-1-title">
                        <h2 id="step-1-title" class="text-lg font-semibold text-gray-900 dark:text-white mb-1">
                            Kebutuhan Utama
                        </h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            Untuk keperluan utama apa Anda menggunakan laptop? Pilihan ini menentukan aturan kebutuhan yang dievaluasi.
                        </p>
                        <fieldset>
                            <legend class="sr-only">Kebutuhan utama penggunaan laptop</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <ChoiceCard
                                    v-for="option in usageOptions"
                                    :key="option.value"
                                    name="usage"
                                    :value="option.value"
                                    :label="option.label"
                                    :hint="option.hint"
                                    v-model="form.usage"
                                />
                            </div>
                        </fieldset>
                        <p v-if="errors.usage" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.usage }}</p>
                    </section>

                    <section v-else-if="step === 2" aria-labelledby="step-2-title">
                        <h2 id="step-2-title" class="text-lg font-semibold text-gray-900 dark:text-white mb-1">
                            Detail Kebutuhan
                        </h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">
                            Beri tahu detail pemakaian Anda — informasi ini dipakai aturan untuk menyimpulkan spesifikasi yang direkomendasikan.
                        </p>

                        <div class="space-y-8">
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Aplikasi apa yang sering Anda gunakan?
                                </h3>
                                <SearchableMultiSelect
                                    v-model="form.application"
                                    :options="applicationOptions"
                                    label="Aplikasi yang sering digunakan"
                                    placeholder="Cari aplikasi..."
                                    empty-text="Aplikasi tidak ditemukan"
                                    :error="errors.application"
                                    input-id="application"
                                />
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Apakah ada kebutuhan tambahan?
                                    <span class="font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
                                </h3>
                                <SearchableMultiSelect
                                    v-model="form.secondary_needs"
                                    :options="secondaryNeedsOptions"
                                    label="Kebutuhan tambahan"
                                    placeholder="Cari kebutuhan..."
                                    empty-text="Kebutuhan tidak ditemukan"
                                    :error="errors.secondary_needs"
                                    input-id="secondary-needs"
                                />
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Seberapa intens penggunaan laptop Anda?
                                </h3>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <ChoiceCard
                                        v-for="option in intensityOptions"
                                        :key="option.value"
                                        name="usage_intensity"
                                        :value="option.value"
                                        :label="option.label"
                                        :hint="option.hint"
                                        v-model="form.usage_intensity"
                                    />
                                </div>
                                <p v-if="errors.usage_intensity" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.usage_intensity }}</p>
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Seberapa besar kebutuhan grafis Anda?
                                </h3>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <ChoiceCard
                                        v-for="option in graphicsOptions"
                                        :key="option.value"
                                        name="graphics_need"
                                        :value="option.value"
                                        :label="option.label"
                                        :hint="option.hint"
                                        v-model="form.graphics_need"
                                    />
                                </div>
                                <p v-if="errors.graphics_need" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.graphics_need }}</p>
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Seberapa tinggi kebutuhan multitasking Anda?
                                </h3>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <ChoiceCard
                                        v-for="option in multitaskingOptions"
                                        :key="option.value"
                                        name="multitasking"
                                        :value="option.value"
                                        :label="option.label"
                                        :hint="option.hint"
                                        v-model="form.multitasking"
                                    />
                                </div>
                                <p v-if="errors.multitasking" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.multitasking }}</p>
                            </div>
                        </div>
                    </section>

                    <!-- Langkah 3: Anggaran + Preferensi + Ringkasan -->
                    <section v-else aria-labelledby="step-3-title">
                        <h2 id="step-3-title" class="text-lg font-semibold text-gray-900 dark:text-white mb-1">
                            Anggaran &amp; Preferensi
                        </h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                            Atur batas anggaran serta preferensi opsional Anda. Laptop di luar rentang anggaran akan dikeluarkan dari katalog. Rekomendasi spesifikasi tetap disimpulkan sistem berdasarkan kebutuhan Anda sebelumnya.
                        </p>

                        <fieldset>
                            <legend class="sr-only">Berapa anggaran maksimal Anda?</legend>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <ChoiceCard
                                    v-for="option in budgetOptions"
                                    :key="option.value"
                                    name="budget_range"
                                    :value="option.value"
                                    :label="option.label"
                                    v-model="form.budget_range"
                                />
                            </div>
                        </fieldset>
                        <p v-if="errors.budget_range" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.budget_range }}</p>

                        <div class="mt-8 space-y-8">
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Apakah Anda memiliki preferensi merek laptop?
                                    <span class="font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
                                </h3>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <ChoiceCard
                                        v-for="option in brandOptions"
                                        :key="option.value"
                                        name="brand"
                                        :value="option.value"
                                        :label="option.label"
                                        :hint="option.hint"
                                        v-model="form.brand"
                                    />
                                </div>
                                <p v-if="errors.brand" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.brand }}</p>
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Seberapa penting portabilitas untuk Anda?
                                    <span class="font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
                                </h3>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <ChoiceCard
                                        v-for="option in portabilityOptions"
                                        :key="option.value"
                                        name="portability"
                                        :value="option.value"
                                        :label="option.label"
                                        :hint="option.hint"
                                        v-model="form.portability"
                                    />
                                </div>
                                <p v-if="errors.portability" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ errors.portability }}</p>
                            </div>
                        </div>

                        <!-- Ringkasan jawaban -->
                        <div class="mt-8 p-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">
                                Ringkasan Jawaban Anda
                            </h3>
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                                <div v-for="item in summaryItems" :key="item.field" class="flex items-start justify-between gap-3">
                                    <div>
                                        <dt class="text-gray-500 dark:text-gray-400">{{ item.title }}</dt>
                                        <dd
                                            class="font-medium"
                                            :class="item.value
                                                ? 'text-gray-900 dark:text-white'
                                                : 'text-gray-400 dark:text-gray-500 font-normal'"
                                        >
                                            {{ item.value || 'Belum dipilih' }}
                                        </dd>
                                    </div>
                                    <button
                                        type="button"
                                        class="shrink-0 text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded"
                                        @click="goToStep(item.step)"
                                    >
                                        Ubah
                                    </button>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <!-- Navigasi -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200 dark:border-gray-700">
                        <inertia-link
                            v-if="step === 1"
                            :href="route('/')"
                            class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                        >
                            Batal
                        </inertia-link>
                        <Button
                            v-else
                            type="button"
                            variant="secondary"
                            @click="goToStep(step - 1)"
                        >
                            Kembali
                        </Button>

                        <Button v-if="step < totalSteps" type="button" variant="primary" @click="nextStep">
                            Lanjutkan
                        </Button>
                        <Button v-else type="submit" variant="primary" :loading="isLoading">
                            Mulai Diagnosis
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/Button.vue';
import ChoiceCard from '@/components/ChoiceCard.vue';
import SearchableMultiSelect from '@/components/SearchableMultiSelect.vue';
import { CONSULTATION_STEPS, TOTAL_STEPS, advanceStep, clampStep, filledFacts, stepForError, validateWizardStep } from '@/utils/wizard';

interface ChoiceOption {
    value: string;
    label: string;
    hint?: string;
}

interface FormState {
    brand: string | null;
    budget_range: string | null;
    usage: string | null;
    portability: string | null;
    application: string[];
    secondary_needs: string[];
    usage_intensity: string | null;
    graphics_need: string | null;
    multitasking: string | null;
}

// Laravel mengirim pesan validasi sebagai string per field (Inertia onError).
interface ErrorResponse {
    [key: string]: string | string[];
}

const steps = CONSULTATION_STEPS;

const totalSteps = TOTAL_STEPS;

// Nilai pilihan identik dengan kontrak request backend lama —
// tidak ada opsi baru yang dikarang.
const usageOptions: ChoiceOption[] = [
    { value: 'kuliah', label: 'Kuliah dan tugas kampus', hint: 'Browser, office, presentasi, riset' },
    { value: 'programming', label: 'Programming dan development', hint: 'Kode, kompilasi, container' },
    { value: 'content-creation', label: 'Content creation', hint: 'Desain, video, streaming' },
    { value: 'gaming', label: 'Gaming', hint: 'Game dan hiburan' },
];

const budgetOptions: ChoiceOption[] = [
    { value: '< 10000000', label: 'Kurang dari Rp10.000.000' },
    { value: '10000000 - 15000000', label: 'Rp10.000.000 - Rp15.000.000' },
    { value: '> 15000000', label: 'Lebih dari Rp15.000.000' },
];

const brandOptions: ChoiceOption[] = [
    { value: 'any', label: 'Tidak ada preferensi' },
    { value: 'ASUS', label: 'ASUS' },
    { value: 'Lenovo', label: 'Lenovo' },
    { value: 'Acer', label: 'Acer' },
];

const portabilityOptions: ChoiceOption[] = [
    { value: 'high', label: 'Sangat penting', hint: 'Ringan, sering dibawa' },
    { value: 'medium', label: 'Cukup penting', hint: 'Kadang dibawa' },
    { value: 'low', label: 'Tidak terlalu penting', hint: 'Lebih sering di tempat tetap' },
];

const applicationOptions: ChoiceOption[] = [
    { value: 'vscode', label: 'VS Code', hint: 'Editor kode, ringan untuk coding ringan-sedang' },
    { value: 'android-studio', label: 'Android Studio', hint: 'Emulasi Android, sangat berat' },
    { value: 'docker', label: 'Docker', hint: 'Kontainer, emulasi runtime, development' },
    { value: 'figma', label: 'Figma', hint: 'Desain UI/UX' },
    { value: 'photoshop', label: 'Photoshop', hint: 'Edit foto, desain grafis' },
    { value: 'blender', label: 'Blender', hint: '3D modeling dan animasi' },
    { value: 'sketchup', label: 'SketchUp', hint: 'Pemodelan 3D arsitektur' },
    { value: 'ms-office', label: 'MS Office', hint: 'Word, Excel, PowerPoint' },
    { value: 'browser', label: 'Browser (banyak tab)', hint: 'Riset, kuliah online' },
];

const secondaryNeedsOptions: ChoiceOption[] = [
    { value: 'gaming', label: 'Gaming', hint: 'Game dan hiburan' },
    { value: 'video-editing', label: 'Video Editing', hint: 'Edit dan render video' },
    { value: 'data-science', label: 'Data Science/AI', hint: 'Analisis, machine learning' },
    { value: 'cad-3d', label: 'CAD/3D', hint: 'Pemodelan arsitektur/teknik' },
    { value: 'vm-emulator', label: 'Virtual Machine/Emulator', hint: 'Jalankan OS/emulator kedua' },
];

const intensityOptions: ChoiceOption[] = [
    { value: 'ringan', label: 'Ringan', hint: 'Satu aplikasi, penggunaan singkat' },
    { value: 'sedang', label: 'Sedang', hint: 'Beberapa aplikasi, beberapa jam per hari' },
    { value: 'berat', label: 'Berat', hint: 'Berbagai aplikasi sekaligus, berjam-jam' },
];

const graphicsOptions: ChoiceOption[] = [
    { value: 'rendah', label: 'Rendah', hint: 'Tidak ada editing visual, hanya dokumen' },
    { value: 'sedang', label: 'Sedang', hint: 'Desain ringan, edit foto occasional' },
    { value: 'tinggi', label: 'Tinggi', hint: 'Editing video, 3D, gaming' },
];

const multitaskingOptions: ChoiceOption[] = [
    { value: 'rendah', label: 'Rendah', hint: 'Satu aplikasi fokus dalam satu waktu' },
    { value: 'sedang', label: 'Sedang', hint: 'Kadang buka beberapa aplikasi sekaligus' },
    { value: 'tinggi', label: 'Tinggi', hint: 'Sering banyak aplikasi terbuka bersamaan' },
];

const form = ref<FormState>({
    brand: null,
    budget_range: null,
    usage: null,
    portability: null,
    application: [],
    secondary_needs: [],
    usage_intensity: null,
    graphics_need: null,
    multitasking: null,
});

const errors = ref<ErrorResponse>({});
const isLoading = ref(false);
const step = ref(1);

const lookupLabel = (options: ChoiceOption[], value: string | string[] | null): string | null => {
    if (!value) return null;

    if (Array.isArray(value)) {
        if (value.length === 0) return null;
        const labels = value
            .map((v) => options.find((option) => option.value === v)?.label ?? v);

        return labels.join(', ');
    }

    return options.find((option) => option.value === value)?.label ?? value;
};

const summaryItems = computed(() => [
    { field: 'usage', title: 'Kebutuhan Utama', step: 1, value: lookupLabel(usageOptions, form.value.usage) },
    { field: 'application', title: 'Aplikasi', step: 2, value: lookupLabel(applicationOptions, form.value.application) },
    { field: 'secondary_needs', title: 'Kebutuhan Tambahan', step: 2, value: lookupLabel(secondaryNeedsOptions, form.value.secondary_needs) },
    { field: 'usage_intensity', title: 'Intensitas', step: 2, value: lookupLabel(intensityOptions, form.value.usage_intensity) },
    { field: 'graphics_need', title: 'Kebutuhan Grafis', step: 2, value: lookupLabel(graphicsOptions, form.value.graphics_need) },
    { field: 'multitasking', title: 'Multitasking', step: 2, value: lookupLabel(multitaskingOptions, form.value.multitasking) },
    { field: 'budget_range', title: 'Anggaran', step: 3, value: lookupLabel(budgetOptions, form.value.budget_range) },
    { field: 'brand', title: 'Merek', step: 3, value: lookupLabel(brandOptions, form.value.brand) },
    { field: 'portability', title: 'Portabilitas', step: 3, value: lookupLabel(portabilityOptions, form.value.portability) },
]);

/** Validasi klien per langkah (field wajib). Server tetap otoritatif. */
const validateStep = (target: number): boolean => {
    const { valid, errors: stepErrors } = validateWizardStep(target, form.value, steps);
    const next: ErrorResponse = { ...errors.value };

    // Bersihkan error lama milik langkah ini, lalu terapkan hasil validasi baru.
    for (const field of steps[target - 1]?.fields ?? []) {
        delete next[field];
    }
    Object.assign(next, stepErrors);

    errors.value = next;

    return valid;
};

/** Loncat ke langkah yang memuat field (dipakai tombol Ubah & error server). */
const goToStep = (target: number) => {
    step.value = clampStep(target, totalSteps);
};

const nextStep = () => {
    step.value = advanceStep(step.value, validateStep(step.value));
};

// Error server: tampilkan di langkah yang memuat field bermasalah.
const focusStepWithError = (error: ErrorResponse) => {
    const target = stepForError(error, steps);
    if (target !== null) {
        goToStep(target);
    }
};

const submitForm = () => {
    // Validasi seluruh langkah; bila ada yang kosong, kembali ke langkahnya.
    for (let target = 1; target <= totalSteps; target++) {
        if (!validateStep(target)) {
            goToStep(target);
            return;
        }
    }

    if (isLoading.value) return;

    errors.value = {};
    isLoading.value = true;

    router.post(
        route('diagnostic-sessions.store'),
        { input_facts: filledFacts(form.value) },
        {
            onError: (error) => {
                errors.value = error;
                focusStepWithError(error);
            },
            onFinish: () => {
                isLoading.value = false;
            },
        }
    );
};
</script>
