/**
 * Test logika pemformatan spesifikasi rekomendasi hasil inferensi
 * (utils/specRecommendation.ts) tanpa dependency tambahan.
 *
 * Jalankan: npm run test:js   (node --experimental-strip-types --test tests/Js/*.test.mjs)
 *
 * Skenario yang dicakup:
 * - Nilai rec_* diformat ke label yang mudah dipahami (dasar/menengah/tinggi,
 *   RAM GB, storage GB tanpa klaim SSD, GPU diskret/terintegrasi).
 * - Storage TIDAK diberi label SSD karena basis pengetahuan hanya
 *   menyimpulkan kapasitas, bukan jenis storage.
 * - Atribut rec_* yang tidak tersimpulkan tidak diisi nilai fiktif.
 * - final_facts kosong / null menghasilkan daftar kosong.
 * - Tidak menyebut match score/persentase.
 */
import assert from 'node:assert/strict';
import test from 'node:test';

import {
    INFERRED_SPEC_FIELDS,
    INFERRED_SPEC_LABELS,
    collectRecommendedSpecs,
    formatInferredSpecValue,
    hasAnyInferredSpec,
} from '../../resources/js/utils/specRecommendation.ts';

test('format processor menampilkan padanan seri Intel dan AMD tanpa mengarang model atau generasi', () => {
    assert.equal(formatInferredSpecValue('rec_processor', 'kelas-dasar'), 'Kelas dasar — Intel Core i3 atau AMD Ryzen 3');
    assert.equal(formatInferredSpecValue('rec_processor', 'kelas-menengah'), 'Kelas menengah — Intel Core i5 atau AMD Ryzen 5');
    assert.equal(formatInferredSpecValue('rec_processor', 'kelas-tinggi'), 'Kelas tinggi — Intel Core i7 atau AMD Ryzen 7');
});

test('format RAM dan storage menampilkan kapasitas tanpa klaim SSD', () => {
    assert.equal(formatInferredSpecValue('rec_ram_gb', '16'), 'RAM 16 GB');
    assert.equal(formatInferredSpecValue('rec_ram_gb', 16), 'RAM 16 GB', 'Number tetap diformat sama');
    assert.equal(formatInferredSpecValue('rec_storage_gb', '1000'), 'Penyimpanan 1000 GB');
    assert.equal(formatInferredSpecValue('rec_storage_gb', '256'), 'Penyimpanan 256 GB');
    // Penyimpanan TIDAK menyebut SSD — basis pengetahuan hanya kapasitas.
    assert.ok(!formatInferredSpecValue('rec_storage_gb', '1000').includes('SSD'));
});

test('format GPU dedicated/integrated ke label Indonesia', () => {
    assert.equal(formatInferredSpecValue('rec_gpu', 'dedicated'), 'GPU diskret');
    assert.equal(formatInferredSpecValue('rec_gpu', 'integrated'), 'GPU terintegrasi');
});

test('nilai tak dikenal ditampilkan polos, bukan dibuat-buat', () => {
    assert.equal(formatInferredSpecValue('rec_processor', 'kelas-sangat-tinggi'), 'kelas-sangat-tinggi');
    assert.equal(formatInferredSpecValue('rec_gpu', 'kartu-grafis'), 'kartu-grafis');
    assert.equal(formatInferredSpecValue('rec_ram_gb', ''), '');
    assert.equal(formatInferredSpecValue('rec_ram_gb', null), '');
    assert.equal(formatInferredSpecValue('rec_ram_gb', undefined), '');
});

test('collectRecommendedSpecs hanya memuat atribut yang benar-benar disimpulkan', () => {
    const finalFacts = {
        usage: 'programming',
        application: 'android-studio',
        rec_processor: 'kelas-menengah',
        rec_ram_gb: '16',
        rec_gpu: 'dedicated',
        // rec_storage_gb tidak tersimpulkan → tidak boleh muncul.
    };

    const specs = collectRecommendedSpecs(finalFacts);

    assert.deepEqual(
        specs.map((spec) => spec.key),
        ['rec_processor', 'rec_ram_gb', 'rec_gpu']
    );
    assert.equal(specs[0].label, 'Processor');
    assert.equal(specs[0].value, 'Kelas menengah — Intel Core i5 atau AMD Ryzen 5');
    assert.equal(specs[1].label, 'RAM');
    assert.equal(specs[1].value, 'RAM 16 GB');
    assert.equal(specs[2].label, 'GPU');
    assert.equal(specs[2].value, 'GPU diskret');
});

test('collectRecommendedSpecs dengan final_facts kosong/null menghasilkan array kosong', () => {
    assert.deepEqual(collectRecommendedSpecs(null), []);
    assert.deepEqual(collectRecommendedSpecs(undefined), []);
    assert.deepEqual(collectRecommendedSpecs({}), []);
    assert.deepEqual(collectRecommendedSpecs({ usage: 'kuliah' }), []);
});

test('nilai kosong pada rec_* diabaikan (tidak menjadi nilai palsu)', () => {
    const specs = collectRecommendedSpecs({ rec_ram_gb: '', rec_processor: null });
    assert.deepEqual(specs, []);
});

test('hasAnyInferredSpec benar hanya bila setidaknya satu kesimpulan spesifikasi', () => {
    assert.equal(hasAnyInferredSpec(null), false);
    assert.equal(hasAnyInferredSpec({ usage: 'kuliah' }), false);
    assert.equal(hasAnyInferredSpec({ rec_ram_gb: '16' }), true);
    assert.equal(hasAnyInferredSpec({ rec_processor: 'kelas-dasar' }), true);
});

test('INFERRED_SPEC_FIELDS hanya atribut yang didukung basis pengetahuan', () => {
    assert.deepEqual(
        [...INFERRED_SPEC_FIELDS].sort(),
        ['rec_battery_wh', 'rec_gpu', 'rec_processor', 'rec_ram_gb', 'rec_storage_gb', 'rec_weight_kg'].sort()
    );
});

test('label tampilan tersedia untuk seluruh field kesimpulan', () => {
    for (const field of INFERRED_SPEC_FIELDS) {
        assert.ok(INFERRED_SPEC_LABELS[field], `label untuk ${field} ada`);
    }
});

test('format weight (berat) ke unit jam', () => {
    assert.equal(formatInferredSpecValue('rec_weight_kg', '1.5'), '1.5 kg');
    assert.equal(formatInferredSpecValue('rec_weight_kg', '2.2'), '2.2 kg');
    assert.equal(formatInferredSpecValue('rec_weight_kg', '1.0'), '1.0 kg');
});

test('format battery ke unit Wh', () => {
    assert.equal(formatInferredSpecValue('rec_battery_wh', '45'), '45 Wh');
    assert.equal(formatInferredSpecValue('rec_battery_wh', '56'), '56 Wh');
    assert.equal(formatInferredSpecValue('rec_battery_wh', '44'), '44 Wh');
});
