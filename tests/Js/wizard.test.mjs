/**
 * Test logika wizard konsultasi (utils/wizard.ts) tanpa dependency tambahan.
 *
 * Jalankan: npm run test:js   (node --experimental-strip-types --test tests/Js/)
 *
 * Skenario yang dicakup:
 * - Validasi per langkah: field wajib kosong -> error, terisi -> lolos.
 * - Field opsional (brand, portabilitas) tidak memblokir langkah.
 * - nextStep/advanceStep: tidak berpindah bila validasi gagal.
 * - Jawaban tetap utuh saat berpindah langkah (state values tak disentuh).
 * - Payload input_facts hanya memuat field terisi (kontrak backend lama).
 * - Pemetaan error server ke langkah yang memuat field bermasalah.
 *
 * Catatan: input spesifikasi manual (processor/RAM/storage) telah dihapus
 * dari wizard sesuai judul penelitian. Pengguna tidak memilih spesifikasi —
 * sistem menyimpulkan lewat Forward Chaining.
 */
import assert from 'node:assert/strict';
import test from 'node:test';

import {
    CONSULTATION_STEPS,
    TOTAL_STEPS,
    advanceStep,
    clampStep,
    filledFacts,
    stepForError,
    validateWizardStep,
} from '../../resources/js/utils/wizard.ts';

const emptyValues = () => ({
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

test('TOTAL_STEPS = 3', () => {
    assert.equal(TOTAL_STEPS, 3);
});

test('validasi langkah 1: usage wajib', () => {
    const empty = validateWizardStep(1, emptyValues(), CONSULTATION_STEPS);
    assert.equal(empty.valid, false);
    assert.ok('usage' in empty.errors);

    const filled = validateWizardStep(1, { ...emptyValues(), usage: 'kuliah' }, CONSULTATION_STEPS);
    assert.equal(filled.valid, true);
    assert.deepEqual(filled.errors, {});
});

test('validasi langkah 2: detail kebutuhan array & single-select', () => {
    // application adalah array multi-select; minimal 1 item wajib.
    // secondary_needs array tapi opsional.
    const valid = {
        ...emptyValues(),
        application: ['vscode', 'docker'],
        usage_intensity: 'berat',
        graphics_need: 'sedang',
        multitasking: 'tinggi',
    };
    const result = validateWizardStep(2, valid, CONSULTATION_STEPS);
    assert.equal(result.valid, true, 'Step 2 valid dengan aplikasi terisi');

    // secondary_needs opsional (array kosong).
    const noSecondary = { ...valid, secondary_needs: [] };
    assert.equal(validateWizardStep(2, noSecondary, CONSULTATION_STEPS).valid, true, 'secondary_needs array kosong tidak memblokir');

    // aplikasi array kosong → gagal.
    const missing = { ...emptyValues() };
    missing.application = [];
    const emptyApp = validateWizardStep(2, missing, CONSULTATION_STEPS);
    assert.equal(emptyApp.valid, false);
    assert.ok('application' in emptyApp.errors, 'Aplikasi wajib minimal 1');

    // Single-select lain juga wajib.
    const missingIntensity = { ...valid, usage_intensity: null };
    assert.equal(validateWizardStep(2, missingIntensity, CONSULTATION_STEPS).valid, false);
});

test('validasi langkah 3: budget wajib, brand & portabilitas opsional', () => {
    const empty = validateWizardStep(3, emptyValues(), CONSULTATION_STEPS);
    assert.equal(empty.valid, false);
    assert.ok('budget_range' in empty.errors);

    const filled = validateWizardStep(3, { ...emptyValues(), budget_range: '< 10000000' }, CONSULTATION_STEPS);
    assert.equal(filled.valid, true);
    assert.ok(!('brand' in filled.errors), 'Brand opsional');
    assert.ok(!('portability' in filled.errors), 'Portabilitas opsional');
});

test('advanceStep tidak berpindah langkah saat validasi gagal', () => {
    const values = emptyValues(); // usage belum dipilih
    const { valid } = validateWizardStep(1, values, CONSULTATION_STEPS);
    assert.equal(advanceStep(1, valid), 1, 'Tombol Lanjutkan tidak boleh berpindah bila wajib kosong');
});

test('advanceStep berpindah tepat satu langkah saat valid', () => {
    const values = { ...emptyValues(), usage: 'programming' };
    const { valid } = validateWizardStep(1, values, CONSULTATION_STEPS);
    assert.equal(advanceStep(1, valid), 2);
});

test('clampStep membatasi rentang langkah 1..TOTAL_STEPS', () => {
    assert.equal(clampStep(0), 1);
    assert.equal(clampStep(-3), 1);
    assert.equal(clampStep(TOTAL_STEPS + 5), TOTAL_STEPS);
    assert.equal(clampStep(NaN), 1);
    assert.equal(clampStep(2.9), 2);
});

test('jawaban tetap utuh saat bolak-balik langkah', () => {
    const values = emptyValues();

    // Langkah 1 valid -> 2.
    values.usage = 'kuliah';
    assert.equal(advanceStep(1, validateWizardStep(1, values, CONSULTATION_STEPS).valid), 2);

    // Kembali ke 1: values tidak diubah oleh logika wizard.
    values.application = ['ms-office', 'browser'];
    values.usage_intensity = 'ringan';
    values.graphics_need = 'rendah';
    values.multitasking = 'rendah';
    assert.equal(validateWizardStep(1, values, CONSULTATION_STEPS).valid, true, 'Jawaban langkah 1 tetap tersimpan');

    // Lanjut ke 2 -> 3 (langkah akhir; submit via tombol, bukan advanceStep).
    assert.equal(advanceStep(2, validateWizardStep(2, values, CONSULTATION_STEPS).valid), 3);
    values.budget_range = '10000000 - 15000000';
    assert.equal(validateWizardStep(3, values, CONSULTATION_STEPS).valid, true);
    // advanceStep(3) tidak melompat di luar rentang wizard.
    assert.equal(advanceStep(3, true), 3, 'Langkah 3 adalah langkah akhir wizard');
});

test('filledFacts hanya mengirim field terisi (tanpa input spec manual)', () => {
    const values = {
        ...emptyValues(),
        usage: 'gaming',
        application: ['blender', 'photoshop'],
        usage_intensity: 'berat',
        graphics_need: 'tinggi',
        multitasking: 'tinggi',
        budget_range: '> 15000000',
        brand: 'ASUS',
    };
    const payload = filledFacts(values);

    assert.ok(!('processor' in payload), 'Processor bukan input pengguna');
    assert.ok(!('ram_gb' in payload), 'RAM bukan input pengguna');
    assert.ok(!('storage_gb' in payload), 'Storage bukan input pengguna');
    assert.deepEqual(
        Object.keys(payload).sort(),
        ['application', 'brand', 'budget_range', 'graphics_need', 'multitasking', 'usage', 'usage_intensity']
    );
    assert.equal(payload.usage, 'gaming');
    assert.equal(payload.graphics_need, 'tinggi');
    assert.deepEqual(payload.application, ['blender', 'photoshop'], 'Array dikirim utuh, tanpa flatten');
});

test('filledFacts tidak mengirim array kosong', () => {
    const values = {
        ...emptyValues(),
        usage: 'kuliah',
        application: ['ms-office'],
        usage_intensity: 'ringan',
        graphics_need: 'rendah',
        multitasking: 'rendah',
        budget_range: '< 10000000',
        secondary_needs: [], // kosong tidak dikirim
    };
    const payload = filledFacts(values);
    assert.ok(!('secondary_needs' in payload), 'secondary_needs kosong tidak ikut dikirim');
    assert.deepEqual(payload.application, ['ms-office']);
});

test('stepForError memetakan error server ke langkah yang memuat field', () => {
    assert.equal(stepForError({ usage: 'Pilih usage.' }, CONSULTATION_STEPS), 1);
    assert.equal(stepForError({ application: 'Wajib.' }, CONSULTATION_STEPS), 2);
    assert.equal(stepForError({ graphics_need: 'Wajib.' }, CONSULTATION_STEPS), 2);
    assert.equal(stepForError({ budget_range: 'Wajib.' }, CONSULTATION_STEPS), 3);
    assert.equal(stepForError({ input_facts: 'Array.' }, CONSULTATION_STEPS), null);
    assert.equal(stepForError(null, CONSULTATION_STEPS), null);
});
