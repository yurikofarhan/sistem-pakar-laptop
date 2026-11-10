/**
 * Test logika sidebar menu hasil diagnosis & perbandingan
 * (utils/resultTabs.ts) tanpa dependency tambahan.
 *
 * Jalankan: npm run test:js   (node --experimental-strip-types --test tests/Js/*.test.mjs)
 *
 * Skenario yang dicakup:
 * - Struktur menu: urutan, label, indikator jumlah pilihan (n/3).
 * - Navigasi keyboard menu (panah vertikal/horizontal, Home, End).
 * - toggleCompareId: tambah/hapus, batas maksimal 3, tanpa duplikat,
 *   dan pilihan tidak hilang saat berpindah menu.
 * - compareView: tabel hanya muncul bila >= 2 kandidat.
 * - statusFromDetails: sumber status dari evaluasi aturan (data baru & lama).
 * - requirementTexts: struktur requirements & fallback met/unmet data lama.
 * - compareCellValue: data aktual + nilai "Tidak tersedia".
 */
import assert from 'node:assert/strict';
import test from 'node:test';

import {
    ASSESSMENT_ROWS,
    ASSESSMENT_STATUS_LABELS,
    ASSESSMENT_NOT_REQUIRED,
    COMPARE_ROW_LABELS,
    COMPARE_UNAVAILABLE,
    MAX_COMPARE,
    RESULT_TABS,
    buildSpecAssessment,
    compareCellValue,
    comparisonTabLabel,
    compareView,
    nextResultTab,
    requirementTexts,
    statusFromDetails,
    toggleCompareId,
} from '../../resources/js/utils/resultTabs.ts';

const formatPrice = (value) => `Rp${value}`;

test('struktur menu: urutan Ringkasan, Rekomendasi, Perbandingan', () => {
    assert.deepEqual(
        RESULT_TABS.map((tab) => tab.key),
        ['ringkasan', 'rekomendasi', 'perbandingan']
    );
});

test('label menu perbandingan menampilkan jumlah pilihan (n/3)', () => {
    assert.equal(comparisonTabLabel(0), 'Perbandingan 0/3');
    assert.equal(comparisonTabLabel(2), 'Perbandingan 2/3');
    assert.equal(comparisonTabLabel(MAX_COMPARE), 'Perbandingan 3/3');
    assert.equal(comparisonTabLabel(2, 5), 'Perbandingan 2/5');
});

test('keyboard menu: panah (vertikal & horizontal) melingkar, Home/End ke ujung', () => {
    assert.equal(nextResultTab('ringkasan', 'ArrowDown'), 'rekomendasi');
    assert.equal(nextResultTab('rekomendasi', 'ArrowDown'), 'perbandingan');
    assert.equal(nextResultTab('perbandingan', 'ArrowDown'), 'ringkasan', 'Panah bawah di menu terakhir melingkar');
    assert.equal(nextResultTab('ringkasan', 'ArrowUp'), 'perbandingan', 'Panah atas di menu pertama melingkar');
    assert.equal(nextResultTab('rekomendasi', 'ArrowUp'), 'ringkasan');
    assert.equal(nextResultTab('ringkasan', 'ArrowRight'), 'rekomendasi', 'Variasi horizontal (mobile) tetap didukung');
    assert.equal(nextResultTab('perbandingan', 'ArrowLeft'), 'rekomendasi', 'Variasi horizontal (mobile) tetap didukung');
    assert.equal(nextResultTab('rekomendasi', 'Home'), 'ringkasan');
    assert.equal(nextResultTab('rekomendasi', 'End'), 'perbandingan');
    assert.equal(nextResultTab('rekomendasi', 'Enter'), null, 'Tombol non-navigasi diabaikan');
});

test('toggleCompareId: tambah, hapus, dan tanpa duplikat', () => {
    const added = toggleCompareId([], 11);
    assert.deepEqual(added.ids, [11]);
    assert.equal(added.added, true);

    const duplicate = toggleCompareId([11], 11);
    assert.deepEqual(duplicate.ids, [], 'Id sama berarti batal pilihan, bukan duplikat');

    const removed = toggleCompareId([11, 22], 11);
    assert.deepEqual(removed.ids, [22]);
    assert.equal(removed.added, false, 'Menghapus tidak menambah kandidat');
});

test('toggleCompareId: batas maksimal tiga kandidat', () => {
    const ids = [1, 2, 3];
    const result = toggleCompareId(ids, 4);
    assert.deepEqual(result.ids, ids, 'Kandidat keempat harus ditolak');
    assert.equal(result.added, false);

    // Menghapus satu membuka kuota lagi.
    const afterRemove = toggleCompareId(ids, 2);
    assert.deepEqual(afterRemove.ids, [1, 3]);
    const added = toggleCompareId(afterRemove.ids, 4);
    assert.deepEqual(added.ids, [1, 3, 4]);
    assert.equal(added.added, true);
});

test('toggleCompareId tidak menyentuh pilihan lain (aman lintas menu)', () => {
    const current = [5, 6];
    const result = toggleCompareId(current, 7);
    assert.deepEqual(result.ids, [5, 6, 7]);
    assert.deepEqual(current, [5, 6], 'Input tidak boleh dimutasi');
});

test('compareView: tabel baru muncul bila minimal 2 kandidat', () => {
    assert.equal(compareView(0), 'empty');
    assert.equal(compareView(1), 'single');
    assert.equal(compareView(2), 'table');
    assert.equal(compareView(3), 'table');
});

test('statusFromDetails: data baru memakai status evaluasi aturan', () => {
    assert.equal(statusFromDetails({ status: 'sesuai' }), 'sesuai');
    assert.equal(statusFromDetails({ status: 'alternatif' }), 'alternatif');
});

test('statusFromDetails: data lama memakai flag full_match, tanpa klaim palsu', () => {
    assert.equal(statusFromDetails({ full_match: true }), 'sesuai');
    assert.equal(statusFromDetails({ full_match: false }), 'alternatif');
    assert.equal(statusFromDetails(null), 'alternatif', 'Tanpa data dianggap alternatif, bukan terpenuhi');
    assert.equal(statusFromDetails(undefined), 'alternatif');
    assert.equal(statusFromDetails({}), 'alternatif');
});

test('requirementTexts: data baru menyaring requirements berdasarkan passed', () => {
    const details = {
        requirements: [
            { label: 'RAM', actual: '16 GB', required: '8 GB', source_label: 'Aturan RAM', passed: true },
            { label: 'Anggaran', actual: 'Rp12000000', required: 'Rp10000000', source_label: 'Aturan Anggaran', passed: false, reason: 'Harga melebihi batas' },
        ],
    };

    assert.deepEqual(requirementTexts(details, true), [
        'RAM: 16 GB (min. 8 GB — Aturan RAM)',
    ]);
    assert.deepEqual(requirementTexts(details, false), ['Harga melebihi batas']);
});

test('requirementTexts: data lama jatuh ke array met/unmet', () => {
    const legacy = { met: ['RAM 8 GB mencukupi'], unmet: ['Storage 256 GB kurang'], full_match: false };

    assert.deepEqual(requirementTexts(legacy, true), ['RAM 8 GB mencukupi']);
    assert.deepEqual(requirementTexts(legacy, false), ['Storage 256 GB kurang']);
    assert.deepEqual(requirementTexts(null, true), [], 'Tanpa data tidak menghasilkan teks');
});

test('compareCellValue: menampilkan data aktual tiap atribut', () => {
    const spec = {
        price: '12000000',
        processor: 'Intel Core i5',
        ram_gb: 16,
        storage_gb: 512,
        weight_kg: '1.5',
        graphics: 'Intel Iris Xe',
        battery_wh: 54,
    };

    assert.equal(compareCellValue('Harga', spec, formatPrice), 'Rp12000000');
    assert.equal(compareCellValue('Processor', spec, formatPrice), 'Intel Core i5');
    assert.equal(compareCellValue('RAM', spec, formatPrice), '16 GB');
    assert.equal(compareCellValue('Penyimpanan', spec, formatPrice), '512 GB SSD');
    assert.equal(compareCellValue('Berat', spec, formatPrice), '1.5 kg');
    assert.equal(compareCellValue('Graphics', spec, formatPrice), 'Intel Iris Xe');
    assert.equal(compareCellValue('Baterai', spec, formatPrice), '54 Wh');
});

test('compareCellValue: atribut kosong menjadi "Tidak tersedia"', () => {
    assert.equal(COMPARE_UNAVAILABLE, 'Tidak tersedia');

    for (const label of COMPARE_ROW_LABELS) {
        assert.equal(compareCellValue(label, null, formatPrice), COMPARE_UNAVAILABLE, `${label} tanpa spesifikasi`);
        assert.equal(compareCellValue(label, {}, formatPrice), COMPARE_UNAVAILABLE, `${label} spesifikasi kosong`);
    }

    // Atribut tercatat null/kosong spesifik.
    assert.equal(compareCellValue('Graphics', { graphics: null }, formatPrice), COMPARE_UNAVAILABLE);
    assert.equal(compareCellValue('Baterai', { battery_wh: '' }, formatPrice), COMPARE_UNAVAILABLE);
});

test('requirementTexts: syarat yang tidak dievaluasi tidak dihitung terpenuhi', () => {
    const details = {
        requirements: [
            { key: 'battery_wh', label: 'Baterai', passed: true, evaluated: false, reason: 'tidak tercatat, tidak dievaluasi' },
            { key: 'ram_gb', label: 'RAM', passed: true, evaluated: true, reason: 'RAM memenuhi' },
        ],
    };

    assert.deepEqual(requirementTexts(details, true), ['RAM memenuhi']);
    assert.deepEqual(requirementTexts(details, false), []);
});

test('buildSpecAssessment: selalu menampilkan 6 komponen lengkap', () => {
    const spec = {
        processor: 'Intel Core i5',
        ram_gb: 16,
        storage_gb: 512,
        graphics: 'Intel Iris Xe',
        weight_kg: '1.5',
        battery_wh: 54,
    };
    const details = {
        requirements: [
            { key: 'processor', label: 'Processor', required: 'kelas-tinggi', actual: 'Intel Core i5', passed: false, evaluated: true, reason: 'di bawah minimum kelas-tinggi' },
            { key: 'gpu', label: 'GPU', required: 'GPU diskret', passed: false, evaluated: false, reason: 'tidak dapat diklasifikasikan' },
        ],
    };

    const rows = buildSpecAssessment(details, spec);

    assert.equal(rows.length, 6);
    for (const row of rows) {
        assert.ok(row.label, 'label komponen selalu ada');
    }

    const processor = rows.find((r) => r.key === 'processor');
    assert.equal(processor.status, 'failed');
    assert.equal(processor.target, 'kelas-tinggi');
    assert.equal(processor.actual, 'Intel Core i5');

    const gpu = rows.find((r) => r.key === 'gpu');
    assert.equal(gpu.status, 'unknown', 'gpu tidak dievaluasi -> status tidak dinilai');
    assert.equal(gpu.actual, 'Intel Iris Xe');

    const ram = rows.find((r) => r.key === 'ram_gb');
    assert.equal(ram.status, 'not_required', 'tanpa syarat -> tidak disyaratkan');
    assert.equal(ram.target, ASSESSMENT_NOT_REQUIRED);
    assert.equal(ram.actual, '16 GB');

    const battery = rows.find((r) => r.key === 'battery_wh');
    assert.equal(battery.actual, '54 Wh');
});

test('buildSpecAssessment: tanpa spesifikasi katalog memakai aktual kosong', () => {
    const rows = buildSpecAssessment({ requirements: [] }, null);
    assert.equal(rows.length, 6);
    for (const row of rows) {
        assert.equal(row.actual, COMPARE_UNAVAILABLE);
        assert.equal(row.status, 'not_required');
        assert.equal(row.target, ASSESSMENT_NOT_REQUIRED);
    }
});

test('ASSESSMENT_ROWS urutan: processor, RAM, penyimpanan, graphics, berat, baterai', () => {
    assert.deepEqual(
        ASSESSMENT_ROWS.map((row) => row.key),
        ['processor', 'ram_gb', 'storage_gb', 'gpu', 'weight_kg', 'battery_wh']
    );

    for (const status of ['passed', 'failed', 'unknown', 'not_required']) {
        assert.ok(ASSESSMENT_STATUS_LABELS[status], `label status ${status} tersedia`);
    }
});
