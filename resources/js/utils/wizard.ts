/**
 * Logika murni wizard konsultasi (tanpa Vue) agar dapat diuji
 * lewat node --test dan dipakai ulang oleh Create.vue.
 *
 * Kontrak field dan nilai pilihan TIDAK diubah — hanya logika
 * perpindahan langkah dan validasi per langkah yang dipisah.
 */

/** Nilai form konsultasi: string (field tunggal), array (multi-select), atau null. */
export type WizardFieldValue = string | string[] | null;

/** Nilai form konsultasi, keyed by nama field. */
export type WizardValues = Record<string, WizardFieldValue>;

/** Definisi satu langkah wizard. */
export interface WizardStep {
    title: string;
    /** Seluruh field pada langkah ini (navigasi error server). */
    fields: readonly string[];
    /** Field wajib terisi sebelum lanjut (brand/portabilitas opsional). */
    requiredFields: readonly string[];
}

/** Hasil validasi satu langkah. */
export interface WizardValidation {
    valid: boolean;
    errors: Record<string, string>;
}

/** Batas jumlah langkah wizard. */
export const TOTAL_STEPS = 3;

/**
 * Definisi langkah konsultasi.
 *
 * Langkah 1 — kebutuhan utama (wajib).
 * Langkah 2 — detail kebutuhan: aplikasi, intensitas, grafis, multitasking (wajib).
 * Langkah 3 — anggaran (wajib) + preferensi merek & portabilitas (opsional).
 *
 * Pengguna TIDAK memilih spesifikasi (processor/RAM/storage/GPU) — itu
 * disimpulkan sistem lewat aturan Forward Chaining. Field conclusion code
 * inference TIDAK menggunakan prefix yang sama dengan field input agar
 * tidak bentrok saat inferensi.
 */
export const CONSULTATION_STEPS: WizardStep[] = [
    { title: 'Kebutuhan Utama', fields: ['usage'], requiredFields: ['usage'] },
    {
        title: 'Detail Kebutuhan',
        fields: ['application', 'secondary_needs', 'usage_intensity', 'graphics_need', 'multitasking'],
        requiredFields: ['application', 'usage_intensity', 'graphics_need', 'multitasking'],
    },
    {
        title: 'Anggaran & Preferensi',
        fields: ['budget_range', 'brand', 'portability'],
        requiredFields: ['budget_range'],
    },
];

/**
 * Batasi langkah dalam rentang 1..total (lompatan "Ubah"/"Kembali"
 * tidak boleh keluar dari wizard).
 */
export function clampStep(step: number, total: number = TOTAL_STEPS): number {
    if (!Number.isFinite(step)) return 1;

    return Math.min(Math.max(Math.trunc(step), 1), total);
}

/**
 * Langkah berikutnya bila valid; selain itu langkah tetap.
 * Tidak pernah melompat lebih dari satu langkah.
 */
export function advanceStep(current: number, valid: boolean): number {
    if (!valid) return clampStep(current);

    return clampStep(current + 1);
}

/**
 * Validasi klien per langkah: field wajib harus terisi.
 * Server tetap otoritatif — ini hanya UX per langkah.
 *
 * `requiredByStep` opsional: bila diberikan (mis. dari schema backend),
 * field wajib mengikuti schema sehingga menonaktifkan pertanyaan di admin
 * tidak membuat wizard buntu.
 */
export function validateWizardStep(
    step: number,
    values: WizardValues,
    steps: WizardStep[],
    requiredByStep?: Record<number, readonly string[]>
): WizardValidation {
    const definition = steps.find((_, index) => index + 1 === step);
    const requiredFields = requiredByStep?.[step] ?? definition?.requiredFields ?? [];
    const errors: Record<string, string> = {};

    for (const field of requiredFields) {
        const value = values[field];
        if (Array.isArray(value)) {
            // Multi-select: minimal satu pilihan.
            if (value.length === 0) {
                errors[field] = 'Pilih minimal satu.';
            }
        } else if (value === null || value === '') {
            errors[field] = 'Pilihan ini wajib diisi.';
        }
    }

    return {
        valid: Object.keys(errors).length === 0,
        errors,
    };
}

/**
 * Cari langkah pertama yang memuat salah satu field bermasalah
 * (dipakai saat server mengirim error validasi).
 */
export function stepForError(error: Record<string, string | string[]> | null | undefined, steps: WizardStep[]): number | null {
    if (!error) return null;

    for (let index = 0; index < steps.length; index++) {
        const hasError = steps[index].fields.some((field) => field in error);
        if (hasError) return index + 1;
    }

    return null;
}

/**
 * Kunci field yang sudah terisi (untuk payload input_facts).
 * Nilai null tidak dikirim — sama seperti perilaku form lama.
 */
export function filledFacts(values: WizardValues): Record<string, string | string[]> {
    const result: Record<string, string | string[]> = {};

    for (const [key, value] of Object.entries(values)) {
        if (Array.isArray(value)) {
            // Array kosong tidak dikirim — sama seperti null (tidak ada pilihan).
            if (value.length === 0) continue;
            result[key] = value;
        } else if (value !== null && value !== '') {
            result[key] = value;
        }
    }

    return result;
}
