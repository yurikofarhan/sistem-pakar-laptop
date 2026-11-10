/**
 * Logika murni pemformatan spesifikasi hasil inferensi Forward Chaining
 * (tanpa Vue) agar dapat diuji lewat node --test dan dipakai ulang oleh
 * DiagnosticSession/Show.vue.
 *
 * Sumber `diagnostic_session.inference_result.final_facts`.
 * Hanya menyebutkan atribut yang benar-benar disimpulkan aturan.
 * Tidak menambahkan `SSD` pada storage karena basis pengetahuan hanya
 * menentukan kapasitas, bukan jenis storage. Tidak mengubah kelas processor
 * menjadi model processor nyata yang tidak diketahui.
 */

/** Atribut spesifikasi yang dapat disimpulkan basis pengetahuan (rec_*). */
export const INFERRED_SPEC_FIELDS: readonly string[] = [
    'rec_processor',
    'rec_ram_gb',
    'rec_storage_gb',
    'rec_gpu',
    'rec_weight_kg',
    'rec_battery_wh',
];

/** Label tampilan tiap atribut kesimpulan. */
export const INFERRED_SPEC_LABELS: Readonly<Record<string, string>> = {
    rec_processor: 'Processor',
    rec_ram_gb: 'RAM',
    rec_storage_gb: 'Penyimpanan',
    rec_gpu: 'GPU',
    rec_weight_kg: 'Berat',
    rec_battery_wh: 'Baterai',
};

/**
 * Format nilai `rec_*` menjadi teks mudah dipahami.
 * Nilai tak dikenal ditampilkan polos (bukan dibuat-buat).
 */
export function formatInferredSpecValue(key: string, value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '';
    }
    const raw = String(value);

    switch (key) {
        case 'rec_processor':
            return (
                {
                    'kelas-dasar': 'Kelas dasar — Intel Core i3 atau AMD Ryzen 3',
                    'kelas-menengah': 'Kelas menengah — Intel Core i5 atau AMD Ryzen 5',
                    'kelas-tinggi': 'Kelas tinggi — Intel Core i7 atau AMD Ryzen 7',
                }[raw] ?? raw
            );
        case 'rec_ram_gb':
            return /^\d+(\.\d+)?$/.test(raw) ? `RAM ${raw} GB` : `${raw} GB`;
        case 'rec_storage_gb':
            // Basis pengetahuan hanya menyimpulkan kapasitas, bukan jenis
            // storage — tidak boleh menambahkan "SSD".
            return /^\d+(\.\d+)?$/.test(raw) ? `Penyimpanan ${raw} GB` : `${raw} GB`;
        case 'rec_gpu':
            return (
                {
                    dedicated: 'GPU diskret',
                    integrated: 'GPU terintegrasi',
                }[raw] ?? raw
            );
        case 'rec_weight_kg':
            return /^\d+(\.\d+)?$/.test(raw) ? `${raw} kg` : raw;
        case 'rec_battery_wh':
            return /^\d+(\.\d+)?$/.test(raw) ? `${raw} Wh` : raw;
        default:
            return raw;
    }
}

/** Satu baris spesifikasi rekomendasi yang siap tampil. */
export interface RecommendedSpec {
    key: string;
    label: string;
    value: string;
}

/**
 * Ambil spesifikasi rekomendasi dari `final_facts`.
 * Hanya field yang benar-benar ada nilainya (aturan terpicu).
 */
export function collectRecommendedSpecs(finalFacts: Record<string, unknown> | null | undefined): RecommendedSpec[] {
    if (!finalFacts || typeof finalFacts !== 'object') {
        return [];
    }

    const specs: RecommendedSpec[] = [];

    for (const key of INFERRED_SPEC_FIELDS) {
        const value = (finalFacts as Record<string, unknown>)[key];
        if (value === null || value === undefined || value === '') {
            continue; // aturan tidak menyimpulkan atribut ini
        }
        specs.push({
            key,
            label: INFERRED_SPEC_LABELS[key] ?? key,
            value: formatInferredSpecValue(key, value),
        });
    }

    return specs;
}

/**
 * Apakah ada setidaknya satu kesimpulan spesifikasi pada `final_facts`.
 * Dipakai untuk memisahkan "belum bisa disimpulkan lengkap" dari
 * "tidak ada kesimpulan sama sekali".
 */
export function hasAnyInferredSpec(finalFacts: Record<string, unknown> | null | undefined): boolean {
    return collectRecommendedSpecs(finalFacts).length > 0;
}