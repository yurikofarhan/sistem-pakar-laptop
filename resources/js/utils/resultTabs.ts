/**
 * Logika murni sidebar navigasi menu hasil diagnosis dan pemilihan
 * perbandingan laptop (tanpa Vue) agar dapat diuji lewat node --test
 * dan dipakai ulang oleh DiagnosticSession/Show.vue.
 *
 * Tidak ada perubahan kontrak backend: status tetap berasal dari
 * match_details hasil evaluasi aturan (data lama pakai flag full_match).
 */

/** Kunci menu navigasi internal halaman hasil diagnosis. */
export type ResultTabKey = 'ringkasan' | 'rekomendasi' | 'perbandingan';

/** Definisi satu menu sidebar. */
export interface ResultTab {
    key: ResultTabKey;
    label: string;
}

/** Urutan menu sidebar (vertikal di desktop, horizontal di mobile). */
export const RESULT_TABS: readonly ResultTab[] = [
    { key: 'ringkasan', label: 'Ringkasan' },
    { key: 'rekomendasi', label: 'Rekomendasi' },
    { key: 'perbandingan', label: 'Perbandingan' },
];

/** Batas jumlah laptop yang boleh dibandingkan. */
export const MAX_COMPARE = 3;

/** Teks sel ketika atribut laptop tidak tercatat. */
export const COMPARE_UNAVAILABLE = 'Tidak tersedia';

/** Label menu perbandingan dengan indikator jumlah pilihan (n/max). */
export function comparisonTabLabel(count: number, max: number = MAX_COMPARE): string {
    return `Perbandingan ${count}/${max}`;
}

/**
 * Navigasi keyboard tablist (roving tabindex): panah ke bawah/kanan menuju
 * menu berikutnya, ke atas/kiri menuju sebelumnya, Home/End ke ujung.
 * Mengembalikan menu berikutnya, atau null bila tombol bukan navigasi.
 */
export function nextResultTab(current: ResultTabKey, key: string): ResultTabKey | null {
    const index = RESULT_TABS.findIndex((tab) => tab.key === current);
    if (index === -1) return null;

    switch (key) {
        case 'ArrowDown':
        case 'ArrowRight':
            return RESULT_TABS[(index + 1) % RESULT_TABS.length].key;
        case 'ArrowUp':
        case 'ArrowLeft':
            return RESULT_TABS[(index - 1 + RESULT_TABS.length) % RESULT_TABS.length].key;
        case 'Home':
            return RESULT_TABS[0].key;
        case 'End':
            return RESULT_TABS[RESULT_TABS.length - 1].key;
        default:
            return null;
    }
}

/** Hasil toggle pemilihan perbandingan. */
export interface CompareToggleResult {
    ids: number[];
    /** true bila kandidat baru berhasil ditambahkan. */
    added: boolean;
}

/**
 * Tambah/hapus kandidat dari pilihan perbandingan.
 * - Menghapus selalu diperbolehkan (batal pilihan).
 * - Menambah dibatasi `max`; id duplikat tidak ditambahkan dua kali.
 * Murni: tidak menyentuh state tab — pilihan bertahan saat berpindah tab.
 */
export function toggleCompareId(
    current: readonly number[],
    id: number,
    max: number = MAX_COMPARE,
): CompareToggleResult {
    if (current.includes(id)) {
        return { ids: current.filter((existing) => existing !== id), added: false };
    }
    if (current.length >= max) {
        return { ids: [...current], added: false };
    }
    return { ids: [...current, id], added: true };
}

/** Tampilan panel perbandingan berdasarkan jumlah pilihan. */
export type CompareView = 'empty' | 'single' | 'table';

/**
 * Tabel perbandingan hanya muncul bila minimal 2 kandidat.
 * 0 -> empty, 1 -> single (belum cukup), >=2 -> table.
 */
export function compareView(count: number): CompareView {
    if (count >= 2) return 'table';
    if (count === 1) return 'single';
    return 'empty';
}

/** Satu baris persyaratan pada match_details (data baru). */
export interface MatchRequirement {
    key?: string;
    label?: string;
    required?: string;
    actual?: string;
    passed?: boolean;
    /** false = data katalog tidak cukup untuk menilai (bukan lulus/gagal). */
    evaluated?: boolean;
    source_label?: string;
    reason?: string;
}

/** Bentuk match_details yang dipakai UI (data baru & data lama). */
export interface MatchDetails {
    status?: string;
    full_match?: boolean;
    requirements?: MatchRequirement[];
    met?: string[];
    unmet?: string[];
    matches?: string[];
    limitations?: string[];
    fired_rules?: string[];
}

/**
 * Status kandidat dari evaluasi aturan — bukan label buatan.
 * - Data baru: match_details.status ('sesuai' | 'alternatif').
 * - Data lama: flag full_match.
 * - Tanpa keduanya: dianggap alternatif (tidak mengklaim pemenuhan).
 */
export function statusFromDetails(details: MatchDetails | null | undefined): string {
    if (details && typeof details.status === 'string' && details.status !== '') {
        return details.status;
    }
    if (details?.full_match === true) {
        return 'sesuai';
    }
    return 'alternatif';
}

/**
 * Teks persyaratan terpenuhi/belum terpenuhi.
 * Data baru: array requirements. Syarat yang `evaluated === false` TIDAK
 * dihitung sebagai terpenuhi (datanya tidak cukup untuk dinilai).
 * Bila tidak ada requirements sama sekali, fallback ke met/unmet data lama.
 */
export function requirementTexts(
    details: MatchDetails | null | undefined,
    passed: boolean,
): string[] {
    const reqs = details?.requirements ?? [];

    if (reqs.length > 0) {
        return reqs
            .filter((req) => req.passed === passed && (passed === false || req.evaluated !== false))
            .map(
                (req) =>
                    req.reason ||
                    `${req.label}: ${req.actual} (min. ${req.required} — ${req.source_label})`,
            );
    }

    // Fallback data lama: array met/unmet berisi teks alasan.
    return passed
        ? (details?.met ?? details?.matches ?? [])
        : (details?.unmet ?? []);
}

/** Status satu komponen pada penilaian spesifikasi. */
export type AssessmentStatus = 'passed' | 'failed' | 'unknown' | 'not_required';

/** Spesifikasi katalog yang dipakai sebagai nilai aktual. */
export interface AssessmentSpec {
    processor?: string | null;
    ram_gb?: number | null;
    storage_gb?: number | null;
    graphics?: string | null;
    weight_kg?: string | number | null;
    battery_wh?: number | string | null;
}

/** Satu baris tabel penilaian spesifikasi. */
export interface SpecAssessmentRow {
    key: string;
    label: string;
    target: string;
    actual: string;
    status: AssessmentStatus;
    reason?: string;
}

/** Teks target saat aturan tidak menyimpulkan syarat komponen. */
export const ASSESSMENT_NOT_REQUIRED = 'Tidak disyaratkan';

/** Label status penilaian (dipakai badge UI). */
export const ASSESSMENT_STATUS_LABELS: Record<AssessmentStatus, string> = {
    passed: 'Terpenuhi',
    failed: 'Belum terpenuhi',
    unknown: 'Tidak dinilai',
    not_required: 'Tidak disyaratkan',
};

/** Urutan komponen yang selalu ditampilkan pada penilaian spesifikasi. */
export const ASSESSMENT_ROWS = [
    { key: 'processor', label: 'Processor' },
    { key: 'ram_gb', label: 'RAM' },
    { key: 'storage_gb', label: 'Penyimpanan' },
    { key: 'gpu', label: 'Graphics' },
    { key: 'weight_kg', label: 'Berat' },
    { key: 'battery_wh', label: 'Baterai' },
] as const;

/** Nilai aktual komponen dari katalog; kosong -> "Tidak tersedia". */
function assessmentActual(key: string, spec: AssessmentSpec | null | undefined): string {
    if (!spec) return COMPARE_UNAVAILABLE;

    switch (key) {
        case 'processor':
            return spec.processor || COMPARE_UNAVAILABLE;
        case 'ram_gb':
            return spec.ram_gb != null ? `${spec.ram_gb} GB` : COMPARE_UNAVAILABLE;
        case 'storage_gb':
            return spec.storage_gb != null ? `${spec.storage_gb} GB SSD` : COMPARE_UNAVAILABLE;
        case 'gpu':
            return spec.graphics || COMPARE_UNAVAILABLE;
        case 'weight_kg':
            return spec.weight_kg != null && spec.weight_kg !== ''
                ? `${spec.weight_kg} kg`
                : COMPARE_UNAVAILABLE;
        case 'battery_wh':
            return spec.battery_wh != null && spec.battery_wh !== ''
                ? `${spec.battery_wh} Wh`
                : COMPARE_UNAVAILABLE;
        default:
            return COMPARE_UNAVAILABLE;
    }
}

/**
 * Susun penilaian lengkap enam komponen: target (dari aturan/inferensi),
 * aktual (dari katalog), dan status. Komponen tanpa syarat tetap tampil
 * sebagai "Tidak disyaratkan" agar tampilan tidak terkesan hanya menilai
 * sebagian komponen.
 */
export function buildSpecAssessment(
    details: MatchDetails | null | undefined,
    spec: AssessmentSpec | null | undefined,
): SpecAssessmentRow[] {
    const requirements = details?.requirements ?? [];

    return ASSESSMENT_ROWS.map(({ key, label }) => {
        const requirement = requirements.find((req) => req.key === key);

        let status: AssessmentStatus = 'not_required';
        if (requirement) {
            if (requirement.evaluated === false) {
                status = 'unknown';
            } else if (requirement.passed === true) {
                status = 'passed';
            } else {
                status = 'failed';
            }
        }

        return {
            key,
            label,
            target: requirement?.required || ASSESSMENT_NOT_REQUIRED,
            actual: assessmentActual(key, spec),
            status,
            reason: requirement?.reason,
        };
    });
}

/** Spesifikasi minimum yang dipakai tabel perbandingan. */
export interface CompareSpec {
    price?: string | number | null;
    processor?: string | null;
    ram_gb?: number | null;
    storage_gb?: number | null;
    weight_kg?: string | number | null;
    graphics?: string | null;
    battery_wh?: number | string | null;
}

/** Formatter harga (injectable agar logika murni tetap tanpa dependensi). */
export type PriceFormatter = (value: string | number) => string;

/** Label baris tabel perbandingan (urutan tampil). */
export const COMPARE_ROW_LABELS = [
    'Harga',
    'Processor',
    'RAM',
    'Penyimpanan',
    'Berat',
    'Graphics',
    'Baterai',
] as const;

/** Nilai satu sel tabel perbandingan; atribut kosong -> "Tidak tersedia". */
export function compareCellValue(
    label: (typeof COMPARE_ROW_LABELS)[number],
    spec: CompareSpec | null | undefined,
    formatPrice: PriceFormatter,
): string {
    if (!spec) return COMPARE_UNAVAILABLE;

    switch (label) {
        case 'Harga':
            return spec.price != null && spec.price !== '' ? formatPrice(spec.price) : COMPARE_UNAVAILABLE;
        case 'Processor':
            return spec.processor || COMPARE_UNAVAILABLE;
        case 'RAM':
            return spec.ram_gb != null ? `${spec.ram_gb} GB` : COMPARE_UNAVAILABLE;
        case 'Penyimpanan':
            return spec.storage_gb != null ? `${spec.storage_gb} GB SSD` : COMPARE_UNAVAILABLE;
        case 'Berat':
            return spec.weight_kg != null ? `${spec.weight_kg} kg` : COMPARE_UNAVAILABLE;
        case 'Graphics':
            return spec.graphics || COMPARE_UNAVAILABLE;
        case 'Baterai':
            return spec.battery_wh != null && spec.battery_wh !== ''
                ? `${spec.battery_wh} Wh`
                : COMPARE_UNAVAILABLE;
    }
}
