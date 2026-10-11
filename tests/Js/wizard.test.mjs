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
    processor: null,
    ram_gb: null,
    storage_gb: null,
    budget_range: null,
    usage: null,
    portability: null,
});

test('validasi langkah 1: usage wajib', () => {
    const empty = validateWizardStep(1, emptyValues(), CONSULTATION_STEPS);
    assert.equal(empty.valid, false);
    assert.ok('usage' in empty.errors);

    const filled = validateWizardStep(1, { ...emptyValues(), usage: 'kuliah' }, CONSULTATION_STEPS);
    assert.equal(filled.valid, true);
    assert.deepEqual(filled.errors, {});
});

test('validasi langkah 2: processor/ram/storage wajib, brand & portabilitas opsional', () => {
    const values = { ...emptyValues(), processor: 'Intel Core i5', ram_gb: '8', storage_gb: '512' };
    const result = validateWizardStep(2, values, CONSULTATION_STEPS);
    assert.equal(result.valid, true, 'brand/portabilitas null tidak boleh memblokir langkah 2');

    const missing = validateWizardStep(2, { ...values, ram_gb: null }, CONSULTATION_STEPS);
    assert.equal(missing.valid, false);
    assert.ok('ram_gb' in missing.errors);
    assert.ok(!('brand' in missing.errors));
});

test('validasi langkah 3: budget wajib', () => {
    const empty = validateWizardStep(3, emptyValues(), CONSULTATION_STEPS);
    assert.equal(empty.valid, false);
    assert.ok('budget_range' in empty.errors);

    const filled = validateWizardStep(3, { ...emptyValues(), budget_range: '< 10000000' }, CONSULTATION_STEPS);
    assert.equal(filled.valid, true);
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
    values.processor = 'AMD Ryzen 5';
    values.ram_gb = '16';
    values.storage_gb = '512';
    assert.equal(validateWizardStep(1, values, CONSULTATION_STEPS).valid, true, 'Jawaban langkah 1 tetap tersimpan');
    assert.equal(values.usage, 'kuliah');
    assert.equal(values.processor, 'AMD Ryzen 5');

    // Lanjut lagi ke 2 lalu 3.
    assert.equal(advanceStep(2, validateWizardStep(2, values, CONSULTATION_STEPS).valid), 3);
    values.budget_range = '10000000 - 15000000';
    assert.equal(validateWizardStep(3, values, CONSULTATION_STEPS).valid, true);
});

test('filledFacts hanya mengirim field terisi (kontrak request lama)', () => {
    const values = { ...emptyValues(), usage: 'gaming', ram_gb: '32', brand: 'ASUS' };
    const payload = filledFacts(values);

    assert.deepEqual(Object.keys(payload).sort(), ['brand', 'ram_gb', 'usage']);
    assert.equal(payload.usage, 'gaming');
    assert.equal(payload.ram_gb, '32');
    assert.equal(payload.brand, 'ASUS');
    assert.ok(!('processor' in payload), 'Field null tidak boleh ikut dikirim');
});

test('stepForError memetakan error server ke langkah yang memuat field', () => {
    assert.equal(stepForError({ usage: 'Pilih usage.' }, CONSULTATION_STEPS), 1);
    assert.equal(stepForError({ ram_gb: 'Wajib.' }, CONSULTATION_STEPS), 2);
    assert.equal(stepForError({ budget_range: 'Wajib.' }, CONSULTATION_STEPS), 3);
    assert.equal(stepForError({ input_facts: 'Array.' }, CONSULTATION_STEPS), null);
    assert.equal(stepForError(null, CONSULTATION_STEPS), null);
});
