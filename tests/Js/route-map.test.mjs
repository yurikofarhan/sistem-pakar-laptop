/**
 * Regresi helper route() (resources/js/route.ts).
 *
 * Konteks bug: helper route() adalah peta statis manual (bukan Ziggy).
 * Saat route Laravel `admin.users.*` ditambahkan, nama tidak dimasukkan ke
 * peta — fallback-nya `console.warn` lalu return '/'. Akibatnya link
 * "Pengguna" di AdminLayout punya href="/" dan navigasi kembali ke
 * halaman utama, meski route server terdaftar benar.
 *
 * Tes ini memastikan:
 * 1. Route admin.users.* terpetakan ke URL yang benar (sama dengan
 *    route:list Laravel: /admin/users, /admin/users/{id}/role, .../password).
 * 2. Setiap nama route yang dipanggil di source Vue dikenal helper —
 *    mencegah route baru terlewat lagi.
 */
import assert from 'node:assert/strict';
import test from 'node:test';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join, resolve } from 'node:path';

import { route } from '../../resources/js/route.ts';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

test('route admin.users.index terpetakan ke /admin/users', () => {
    assert.equal(route('admin.users.index'), '/admin/users');
});

test('route admin.users.role dan password terpetakan ke endpoint PATCH', () => {
    assert.equal(route('admin.users.role', 7), '/admin/users/7/role');
    assert.equal(route('admin.users.password', 12), '/admin/users/12/password');
});

test('parameter route di-encode', () => {
    assert.equal(route('admin.users.role', '../etc'), '/admin/users/..%2Fetc/role');
});

test('route admin.questions.options.edit dan update memakai parameter question dan option', () => {
    assert.equal(route('admin.questions.options.edit', 1, 4), '/admin/questions/1/options/4/edit');
    assert.equal(route('admin.questions.options.update', 1, 4), '/admin/questions/1/options/4');
    assert.equal(route('admin.questions.options.edit', '../x', 'a/b'), '/admin/questions/..%2Fx/options/a%2Fb/edit');
});

/** Kumpulkan semua file .vue/.ts yang bisa memanggil route(). */
function sourceFiles(dir) {
    const out = [];
    for (const entry of readdirSync(dir)) {
        const full = join(dir, entry);
        if (statSync(full).isDirectory()) {
            out.push(...sourceFiles(full));
        } else if (/\.(vue|ts)$/.test(entry)) {
            out.push(full);
        }
    }
    return out;
}

test('semua nama route yang dipakai di source Vue dikenal helper route()', () => {
    const dirs = ['resources/js/Pages', 'resources/js/Layouts', 'resources/js/components'];
    const unknown = new Set();

    for (const dir of dirs) {
        for (const file of sourceFiles(resolve(root, dir))) {
            const source = readFileSync(file, 'utf8');
            // Tangkap route('nama') maupun route("nama") — termasuk param.
            for (const match of source.matchAll(/[^a-zA-Z]route\(\s*['"]([^'"]+)['"]/g)) {
                const name = match[1];
                if (name.startsWith('/')) continue; // route('/') didukung eksplisit

                // route() mengembalikan '/' untuk nama tak dikenal; nama valid
                // yang menunjuk '/' tidak ada di proyek ini.
                if (route(name) === '/') {
                    unknown.add(`${name} (${file.replace(root + '/', '')})`);
                }
            }
        }
    }

    assert.deepEqual(
        [...unknown],
        [],
        `Nama route berikut tidak ada di peta resources/js/route.ts: ${[...unknown].join(', ')}`
    );
});
