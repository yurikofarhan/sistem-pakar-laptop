/**
 * Test regresi wiring event klik Button.vue dan penggunaannya di halaman
 * konsultasi/hasil (tanpa DOM penuh — hanya memastikan kontrak emit
 * terpasang; logika wizard sendiri diuji di wizard.test.mjs).
 *
 * Konteks bug: Button.vue mendeklarasikan emit `click`, sehingga @click
 * dari parent tidak masuk $attrs. Cabang <button> native sempat tidak
 * memicu emit sama sekali -> tombol Lanjutkan/Kembali mati.
 */
import assert from 'node:assert/strict';
import test from 'node:test';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

const read = (relative) => readFileSync(resolve(root, relative), 'utf8');

test('Button.vue: cabang <button> meneruskan emit click', () => {
    const source = read('resources/js/components/Button.vue');

    // Cabang button harus memicu emit click secara eksplisit (bukan lewat $attrs).
    assert.match(
        source,
        /<button[\s\S]*?@click="emit\('click', \$event\)"/,
        'Cabang <button> Button.vue harus meneruskan @click sebagai emit click'
    );
});

test('Button.vue: cabang Link tetap meneruskan emit click', () => {
    const source = read('resources/js/components/Button.vue');
    assert.match(source, /onLinkClick[\s\S]*?emit\('click', event\)/);
});

test('Create.vue: tombol Lanjutkan terhubung ke nextStep, Kembali ke goToStep', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Create.vue');

    assert.match(source, /@click="nextStep"/, 'Tombol Lanjutkan harus memanggil nextStep');
    assert.match(source, /@click="goToStep\(step - 1\)"/, 'Tombol Kembali harus memanggil goToStep');
    assert.match(source, /type="submit"[^>]*:loading="isLoading"/, 'Submit akhir harus memakai loading guard');
});

test('Show.vue: sidebar menu hasil diagnosis terpasang', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Show.vue');

    // Layout dua kolom: sidebar navigasi + panel konten.
    assert.match(source, /lg:grid-cols-\[15rem_minmax\(0,1fr\)\]/, 'Layout sidebar+konten dua kolom harus ada');
    assert.match(source, /<nav[\s\S]*?aria-label="Navigasi hasil diagnosis"/, 'Sidebar harus berupa nav berlabel');

    assert.match(source, /role="tablist"/, 'Tablist harus ada');
    assert.match(source, /aria-orientation="vertical"/, 'Tablist vertikal di desktop harus diberi aria-orientation');
    assert.match(source, /role="tab"/, 'Setiap menu harus memakai role="tab"');
    assert.match(source, /:aria-selected="activeTab === tab\.key"/, 'aria-selected harus mengikuti menu aktif');
    assert.match(
        source,
        /role="tabpanel"[\s\S]*?v-if="activeTab === 'ringkasan'"|v-if="activeTab === 'ringkasan'"[\s\S]*?role="tabpanel"/,
        'Panel Ringkasan harus hanya dirender saat menu aktif'
    );

    // Panel tidak aktif disembunyikan (v-if), bukan dirender sebagai konten panjang.
    assert.match(source, /v-else-if="activeTab === 'rekomendasi'"/, 'Panel Rekomendasi harus kondisional');
    assert.match(source, /v-else\s+id="panel-perbandingan"/, 'Panel Perbandingan harus kondisional');

    // Mobile: menu dapat digulir horizontal, bukan sidebar yang mempersempit konten.
    assert.match(source, /flex overflow-x-auto[\s\S]{0,120}lg:flex-col/, 'Menu horizontal di mobile, vertikal di desktop');

    // Sidebar sticky: tetap terlihat saat scroll, latar solid agar konten tidak menembus.
    assert.match(
        source,
        /<nav\s+aria-label="Navigasi hasil diagnosis"\s+class="[^"]*sticky top-0 z-10[^"]*lg:self-start/,
        'Nav sidebar harus sticky, ber-z-index, dan self-start di desktop'
    );
    assert.match(source, /bg-white dark:bg-gray-800 rounded-xl shadow-sm/, 'Sidebar butuh latar solid saat posisi sticky');

    // Bandingkan tidak boleh berpindah menu otomatis ("Lihat Perbandingan" eksplisit).
    const toggleBody = source.slice(
        source.indexOf('const toggleCompare ='),
        source.indexOf('// Data rekomendasi')
    );
    assert.ok(
        !toggleBody.includes('activateTab'),
        'toggleCompare tidak boleh mengubah menu aktif'
    );
    assert.match(source, /activateTab\('perbandingan', true\)/, 'Tombol Lihat Perbandingan harus berpindah ke menu Perbandingan');
});

test('Show.vue: panel perbandingan punya empty state dan tombol Pilih Laptop', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Show.vue');

    assert.match(source, /compareState === 'table'/, 'Tabel perbandingan harus muncul saat minimal 2 kandidat');
    assert.match(source, /Belum Cukup Laptop Dipilih/, 'Empty state sebelum 2 laptop dipilih harus ada');
    assert.match(source, /@click="activateTab\('rekomendasi', true\)"\s*>\s*Pilih Laptop/, 'Tombol Pilih Laptop harus berpindah ke tab Rekomendasi');
});
