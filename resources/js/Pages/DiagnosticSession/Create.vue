<template>
    <AppLayout>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="bg-surface rounded-xl shadow-sm overflow-hidden">
                <!-- Header + progres -->
                <div class="px-6 py-8 border-b border-line">
                    <h1 class="text-3xl font-bold text-ink mb-2">
                        Konsultasi Kebutuhan Laptop
                    </h1>
                    <p class="text-ink-soft">
                        Jawab beberapa pertanyaan berikut untuk mendapatkan rekomendasi spesifikasi laptop yang sesuai.
                    </p>

                    <!-- Indikator progres: Langkah X dari 3 -->
                    <div class="mt-6">
                        <div class="flex items-center justify-between text-sm">
                            <p class="font-medium text-blue-600 dark:text-blue-400" aria-live="polite">
                                Langkah {{ step }} dari {{ totalSteps }}
                            </p>
                            <p class="text-ink-soft">
                                {{ steps[step - 1].title }}
                            </p>
                        </div>
                        <ol class="mt-2 flex gap-2" aria-label="Progres langkah konsultasi">
                            <li
                                v-for="(s, index) in steps"
                                :key="s.title"
                                class="flex-1 h-1.5 rounded-full transition-colors"
                                :class="index < step
                                    ? 'bg-blue-600 dark:bg-blue-400'
                                    : 'bg-gray-200 dark:bg-[#334e68]'"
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
                    <section v-if="step === 1 && hasField('usage')" aria-labelledby="step-1-title">
                        <h2 id="step-1-title" class="text-lg font-semibold text-ink mb-1">
                            {{ fieldLabel('usage', 'Kebutuhan Utama') }}
                        </h2>
                        <p class="text-sm text-ink-soft mb-4">
                            {{ fieldDescription('usage') || 'Pilihan ini menentukan aturan kebutuhan yang dievaluasi sistem pakar.' }}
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
                        <h2 id="step-2-title" class="text-lg font-semibold text-ink mb-1">
                            Detail Kebutuhan
                        </h2>
                        <p class="text-sm text-ink-soft mb-6">
                            Beri tahu detail pemakaian Anda — informasi ini dipakai aturan untuk menyimpulkan spesifikasi yang direkomendasikan.
                        </p>

                        <div v-if="hasField('application')" class="space-y-8">
                            <div>
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('application', 'Aplikasi') }}
                                </h3>
                                <p v-if="fieldDescription('application')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('application') }}
                                </p>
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

                            <div v-if="hasField('secondary_needs')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('secondary_needs', 'Kebutuhan Tambahan') }}
                                    <span class="font-normal text-ink-soft">(opsional)</span>
                                </h3>
                                <p v-if="fieldDescription('secondary_needs')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('secondary_needs') }}
                                </p>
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

                            <div v-if="hasField('usage_intensity')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('usage_intensity', 'Tingkat Penggunaan') }}
                                </h3>
                                <p v-if="fieldDescription('usage_intensity')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('usage_intensity') }}
                                </p>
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

                            <div v-if="hasField('graphics_need')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('graphics_need', 'Kebutuhan Grafis') }}
                                </h3>
                                <p v-if="fieldDescription('graphics_need')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('graphics_need') }}
                                </p>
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

                            <div v-if="hasField('multitasking')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('multitasking', 'Multitasking') }}
                                </h3>
                                <p v-if="fieldDescription('multitasking')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('multitasking') }}
                                </p>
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
                        <h2 id="step-3-title" class="text-lg font-semibold text-ink mb-1">
                            Anggaran &amp; Preferensi
                        </h2>
                        <p class="text-sm text-ink-soft mb-4">
                            Atur batas anggaran serta preferensi opsional Anda. Laptop di luar rentang anggaran akan dikeluarkan dari katalog. Rekomendasi spesifikasi tetap disimpulkan sistem berdasarkan kebutuhan Anda sebelumnya.
                        </p>

                        <div v-if="hasField('budget_range')">
                            <h3 class="text-sm font-medium text-ink mb-1">
                                {{ fieldLabel('budget_range', 'Anggaran') }}
                            </h3>
                            <p v-if="fieldDescription('budget_range')" class="text-xs text-ink-soft mb-3">
                                {{ fieldDescription('budget_range') }}
                            </p>
                            <fieldset>
                                <legend class="sr-only">{{ fieldLabel('budget_range', 'Anggaran') }}</legend>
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
                        </div>

                        <div class="mt-8 space-y-8">
                            <div v-if="hasField('brand')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('brand', 'Preferensi Merek') }}
                                    <span class="font-normal text-ink-soft">(opsional)</span>
                                </h3>
                                <p class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('brand') || 'Preferensi merek tidak membatasi hasil; hanya diutamakan saat harga setara.' }}
                                </p>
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

                            <div v-if="hasField('portability')">
                                <h3 class="text-sm font-medium text-ink mb-1">
                                    {{ fieldLabel('portability', 'Portabilitas') }}
                                    <span class="font-normal text-ink-soft">(opsional)</span>
                                </h3>
                                <p v-if="fieldDescription('portability')" class="text-xs text-ink-soft mb-3">
                                    {{ fieldDescription('portability') }}
                                </p>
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
                        <div class="mt-8 p-4 bg-canvas/60 dark:bg-[#1b3047] rounded-lg border border-line">
                            <h3 class="text-sm font-semibold text-ink mb-3">
                                Ringkasan Jawaban Anda
                            </h3>
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                                <div v-for="item in summaryItems" :key="item.field" class="flex items-start justify-between gap-3">
                                    <div>
                                        <dt class="text-ink-soft">{{ item.title }}</dt>
                                        <dd
                                            class="font-medium"
                                            :class="item.value
                                                ? 'text-ink'
                                                : 'text-muted dark:text-ink-soft font-normal'"
                                        >
                                            {{ item.value || 'Belum dipilih' }}
                                        </dd>
                                    </div>
                                    <button
                                        type="button"
                                        class="shrink-0 text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded"
                                        @click="goToStep(item.step)"
                                    >
                                        Ubah
                                    </button>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <!-- Navigasi -->
                    <div class="flex items-center justify-between pt-6 border-t border-line">
                        <inertia-link
                            v-if="step === 1"
                            :href="route('/')"
                            class="text-sm text-ink-soft hover:text-ink dark:hover:text-white"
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
                            Lanjutkan →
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

interface SchemaField {
    field_key: string;
    label: string;
    description: string;
    type: 'single' | 'multi';
    step: number;
    required: boolean;
    options: { value: string; label: string; hint?: string | null }[];
}

interface Props {
    schema: SchemaField[];
}

const props = defineProps<Props>();

// Laravel mengirim pesan validasi sebagai string per field (Inertia onError).
interface ErrorResponse {
    [key: string]: string | string[];
}

const steps = CONSULTATION_STEPS;

const totalSteps = TOTAL_STEPS;

// Transform schema dari backend ke format options yang dipakai komponen
const getOptionsForField = (fieldKey: string): ChoiceOption[] => {
    const field = props.schema.find(f => f.field_key === fieldKey);
    if (!field) return [];
    return field.options.map(opt => ({
        value: opt.value,
        label: opt.label,
        hint: opt.hint || undefined,
    }));
};

// Metadata schema per field: label/deskripsi/wajib dikelola dari admin.
const schemaByKey = computed<Record<string, SchemaField>>(() => {
    const map: Record<string, SchemaField> = {};
    for (const field of props.schema) {
        map[field.field_key] = field;
    }
    return map;
});

/** Field ada & aktif di schema (pertanyaan nonaktif tidak dirender). */
const hasField = (fieldKey: string): boolean => Boolean(schemaByKey.value[fieldKey]);

/** Label heading dari schema, fallback ke teks bawaan. */
const fieldLabel = (fieldKey: string, fallback: string): string =>
    schemaByKey.value[fieldKey]?.label || fallback;

/** Deskripsi dari schema (kosong bila tidak diisi). */
const fieldDescription = (fieldKey: string): string =>
    schemaByKey.value[fieldKey]?.description || '';

// Field wajib per langkah mengikuti schema backend. Bila pertanyaan wajib
// dinonaktifkan di admin, field itu tidak lagi memblokir wizard.
const requiredByStep = computed<Record<number, readonly string[]>>(() => {
    const buckets: Record<number, string[]> = { 1: [], 2: [], 3: [] };
    for (const field of props.schema) {
        if (!field.required) continue;
        (buckets[field.step] ??= []).push(field.field_key);
    }
    return buckets;
});

const usageOptions = computed(() => getOptionsForField('usage'));
const budgetOptions = computed(() => getOptionsForField('budget_range'));
const brandOptions = computed(() => getOptionsForField('brand'));
const portabilityOptions = computed(() => getOptionsForField('portability'));
const applicationOptions = computed(() => getOptionsForField('application'));
const secondaryNeedsOptions = computed(() => getOptionsForField('secondary_needs'));
const intensityOptions = computed(() => getOptionsForField('usage_intensity'));
const graphicsOptions = computed(() => getOptionsForField('graphics_need'));
const multitaskingOptions = computed(() => getOptionsForField('multitasking'));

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
    { field: 'usage', title: fieldLabel('usage', 'Kebutuhan Utama'), step: 1, value: lookupLabel(usageOptions.value, form.value.usage) },
    { field: 'application', title: fieldLabel('application', 'Aplikasi'), step: 2, value: lookupLabel(applicationOptions.value, form.value.application) },
    { field: 'secondary_needs', title: fieldLabel('secondary_needs', 'Kebutuhan Tambahan'), step: 2, value: lookupLabel(secondaryNeedsOptions.value, form.value.secondary_needs) },
    { field: 'usage_intensity', title: fieldLabel('usage_intensity', 'Intensitas'), step: 2, value: lookupLabel(intensityOptions.value, form.value.usage_intensity) },
    { field: 'graphics_need', title: fieldLabel('graphics_need', 'Kebutuhan Grafis'), step: 2, value: lookupLabel(graphicsOptions.value, form.value.graphics_need) },
    { field: 'multitasking', title: fieldLabel('multitasking', 'Multitasking'), step: 2, value: lookupLabel(multitaskingOptions.value, form.value.multitasking) },
    { field: 'budget_range', title: fieldLabel('budget_range', 'Anggaran'), step: 3, value: lookupLabel(budgetOptions.value, form.value.budget_range) },
    { field: 'brand', title: fieldLabel('brand', 'Merek'), step: 3, value: lookupLabel(brandOptions.value, form.value.brand) },
    { field: 'portability', title: fieldLabel('portability', 'Portabilitas'), step: 3, value: lookupLabel(portabilityOptions.value, form.value.portability) },
].filter((item) => hasField(item.field)));

/** Validasi klien per langkah (field wajib). Server tetap otoritatif. */
const validateStep = (target: number): boolean => {
    const { valid, errors: stepErrors } = validateWizardStep(target, form.value, steps, requiredByStep.value);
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
        { input_facts: filledFacts(form.value), wizard: true },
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
