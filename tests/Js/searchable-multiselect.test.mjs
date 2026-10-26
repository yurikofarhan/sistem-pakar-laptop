/**
 * Test regresi kontrak SearchableMultiSelect.vue + integrasinya di
 * Create.vue (tanpa DOM penuh — memeriksa struktur source).
 *
 * Logika wizard murni (validasi array, payload) diuji di wizard.test.mjs.
 * Perilaku operator `in`/`not_in` dengan array diuji di PHP
 * (SpecificationInferenceTest).
 */
import assert from 'node:assert/strict';
import test from 'node:test';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

const read = (relative) => readFileSync(resolve(root, relative), 'utf8');

test('SearchableMultiSelect.vue: chip dipakai utk pilihan aktif dengan tombol hapus', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    // Render setiap pilihan sebagai chip + tombol hapus ×.
    assert.match(source, /v-for="value in modelValue"/, 'Chip harus di-render untuk tiap nilai terpilih');
    assert.match(source, /Hapus \$\{labelOf\(value\)\}/, 'Tombol hapus chip harus ber-aria-label');
    assert.match(source, /removeValue\(value\)/, 'Tombol hapus chip harus memanggil removeValue');
});

test('SearchableMultiSelect.vue: pencarian memfilter dan mengecualikan yang sudah dipilih', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    // Filter computed: case-insensitive, exlude selected.
    assert.match(source, /filteredOptions/, 'Hasil pencarian harus melalui computed filteredOptions');
    assert.match(source, /!selected\.has\(option\.value\)/, 'Aplikasi sudah dipilih tidak boleh muncul lagi');
    assert.match(source, /\.toLowerCase\(\)\.includes\(q\)/, 'Pencarian tidak case-sensitive');
});

test('SearchableMultiSelect.vue: empty state saat tidak ada hasil', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    assert.match(source, /filteredOptions\.length === 0/, 'Harus ada cabang empty state');
    assert.match(source, /emptyText/, 'Empty state harus menampilkan teks kosong');
});

test('SearchableMultiSelect.vue: tambah/hapus tanpa kehilangan pilihan lain', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    // toggleOption menyebar modelValue (�based on array, bukan replace).
    assert.match(source, /\[\.\.\.props\.modelValue, value\]/, 'Tambah harus menyertakan pilihan lama');
    assert.match(source, /props\.modelValue\.filter\(\(v\) => v !== value\)/, 'Hapus satu tidak menghapus pilihan lain');
});

test('SearchableMultiSelect.vue: keyboard ArrowDown/Up/Enter/Escape', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    assert.match(source, /case 'ArrowDown'/, 'Panah bawah harus didukung');
    assert.match(source, /case 'ArrowUp'/, 'Panah atas harus didukung');
    assert.match(source, /case 'Enter'/, 'Enter harus memilih item');
    assert.match(source, /case 'Escape'/, 'Escape harus menutup dropdown');
});

test('SearchableMultiSelect.vue: ARIA combobox/listbox dan label', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    assert.match(source, /role="combobox"/, 'Input pencarian harus role=combobox');
    assert.match(source, /role="listbox"/, 'Daftar hasil harus role=listbox');
    assert.match(source, /aria-expanded/, 'aria-expanded harus mengikuti kondisi buka/tutup');
});

test('Create.vue: aplikasi memakai SearchableMultiSelect dan kebutuhan tambahan ada', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Create.vue');

    // Aplikasi (wajib) + kebutuhan tambahan (opsional) keduanya SearchableMultiSelect.
    assert.match(
        source,
        /v-model="form\.application"\s+:\s*options="applicationOptions"/,
        'Aplikasi harus memakai SearchableMultiSelect dengan applicationOptions'
    );
    assert.match(
        source,
        /v-model="form\.secondary_needs"\s+:\s*options="secondaryNeedsOptions"/,
        'Kebutuhan tambahan harus memakai SearchableMultiSelect dengan secondaryNeedsOptions'
    );
    // Docker tersedia sebagai opsi aplikasi.
    assert.match(source, /\{ value: 'docker', label: 'Docker'/, 'Docker harus ada di applicationOptions');
});

test('Create.vue: FormState dan payload mendukung array aplikasi & kebutuhan tambahan', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Create.vue');

    assert.match(source, /application: string\[\]/, 'FormState.application harus bertipe array');
    assert.match(source, /secondary_needs: string\[\]/, 'FormState.secondary_needs harus bertipe array');
    // Payload: filledFacts kini meneruskan array utuh (tanpa flatten).
    assert.match(source, /input_facts: filledFacts\(form\.value\)/, 'Submit harus memakai filledFacts');
});

// ------------------------------------------------------------------
// Regresi: layout dropdown tidak absolute, opsi terpisah, tidak tercampur.
// ------------------------------------------------------------------

test('SearchableMultiSelect.vue: dropdown pakai layout normal (bukan absolute)', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    // Panel daftar harus berada dalam alur dokumen (inline/block, bukan absolute).
    // v-show memastikan panel hanya terlihat saat isOpen = true.
    assert.match(source, /v-show="isOpen"/, 'Panel harus disembunyikan saat closed');
    assert.doesNotMatch(
        source,
        /<ul[\s\S]*?class="[^"]*absolute/,
        'Panel daftar TIDAK boleh absolute — harus dalam alur layout'
    );
});

test('SearchableMultiSelect.vue: daftar panjang punya batas tinggi dan scroll internal', () => {
    const source = read('resources/js/components/SearchableMultiSelect.vue');

    // max-h-60 menetapkan batas tinggi ~15rem; overflow-auto mengaktifkan scroll.
    assert.match(source, /max-h-60/, 'Daftar harus punya batas tinggi untuk scroll internal');
    assert.match(source, /overflow-auto/, 'Scroll internal harus aktif saat daftar melebihi batas');
});

test('Create.vue: Gaming dan Video Editing tidak boleh muncul di daftar aplikasi', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Create.vue');

    // applicationOptions hanya boleh berisi value aplikasi, bukan kategori kebutuhan.
    // secondaryNeedsOptions boleh berisi gaming/video-editing.
    const appSection = source.match(/const applicationOptions.*?=\s*\[([\s\S]*?)\];/)?.[1] ?? '';
    const secSection = source.match(/const secondaryNeedsOptions.*?=\s*\[([\s\S]*?)\];/)?.[1] ?? '';

    assert.doesNotMatch(appSection, /value:\s*'gaming'/, 'Gaming TIDAK boleh ada di applicationOptions');
    assert.doesNotMatch(appSection, /value:\s*'video-editing'/, 'Video Editing TIDAK boleh ada di applicationOptions');
    assert.doesNotMatch(appSection, /value:\s*'data-science'/, 'Data Science TIDAK boleh ada di applicationOptions');
    assert.doesNotMatch(appSection, /value:\s*'cad-3d'/, 'CAD/3D TIDAK boleh ada di applicationOptions');
    assert.doesNotMatch(appSection, /value:\s*'vm-emulator'/, 'VM/Emulator TIDAK boleh ada di applicationOptions');
    assert.match(secSection, /value:\s*'gaming'/, 'Gaming harus ada di secondaryNeedsOptions');
    assert.match(secSection, /value:\s*'video-editing'/, 'Video Editing harus ada di secondaryNeedsOptions');
});

test('Create.vue: setiap komponen SearchableMultiSelect pakai opsi terpisah', () => {
    const source = read('resources/js/Pages/DiagnosticSession/Create.vue');

    // Pastikan tiap instance SearchableMultiSelect melempar prop :options yang beda.
    // application → applicationOptions, secondary_needs → secondaryNeedsOptions.
    // Cari deklarasi template SearchableMultiSelect bertanda :options.
    const appUsesApp = /SearchableMultiSelect[\s\S]*?v-model="form\.application"[\s\S]*?:options="applicationOptions"/;
    const secUsesSec = /SearchableMultiSelect[\s\S]*?v-model="form\.secondary_needs"[\s\S]*?:options="secondaryNeedsOptions"/;

    assert.match(source, appUsesApp, 'Komponen aplikasi harus melempar :options="applicationOptions"');
    assert.match(source, secUsesSec, 'Komponen kebutuhan tambahan harus melempar :options="secondaryNeedsOptions"');
});
