/**
 * Test composable useTheme() dengan DOM tiruan (tanpa dependency tambahan).
 *
 * Jalankan: npm run test:js   (node --experimental-strip-types --test tests/Js/)
 *
 * Skenario yang dicakup:
 * - Light -> Dark langsung menambah class `.dark` (sinkron, tanpa reload).
 * - Dark -> Light langsung menghapus class `.dark`.
 * - System mengikuti preferensi OS dan merespons perubahan matchMedia.
 * - Pilihan tema tersimpan di localStorage dan dipulihkan saat "refresh".
 * - Navigasi Inertia (component unmount/remount) tidak mereset tema dan
 *   klik toggle tetap berfungsi (regresi watcher effect-scope disposal).
 */
import assert from 'node:assert/strict';
import test from 'node:test';

let importCounter = 0;

/** Beri kesempatan flush watcher Vue ('pre' -> microtask/setTimeout). */
const nextFlush = () => new Promise((resolve) => setTimeout(resolve, 0));

function createClassList() {
    const set = new Set();
    return {
        add: (name) => void set.add(name),
        remove: (name) => void set.delete(name),
        contains: (name) => set.has(name),
        toggle(name, force) {
            if (force === undefined) {
                set.has(name) ? set.delete(name) : set.add(name);
                return !set.has(name);
            }
            if (force) set.add(name);
            else set.delete(name);
            return force;
        },
    };
}

/**
 * Pasang global window/document tiruan + kontrol perubahan preferensi OS.
 * `sharedStorage` dipakai untuk mensimulasikan refresh (localStorage bertahan).
 */
function setupEnvironment({ storedTheme = null, systemDark = false, sharedStorage = null } = {}) {
    const storage = sharedStorage ?? new Map();
    if (storedTheme !== null) storage.set('theme', storedTheme);

    const classList = createClassList();
    const listeners = new Set();
    const systemDarkRef = { value: systemDark };

    const mediaQueryList = {
        get matches() {
            return systemDarkRef.value;
        },
        addEventListener: (_type, listener) => void listeners.add(listener),
        removeEventListener: (_type, listener) => void listeners.delete(listener),
    };

    // `createElement`/`createElementNS` dibutuhkan saat modul vue (runtime-dom)
    // pertama dimuat; tidak pernah dipakai oleh useTheme.
    globalThis.document = {
        nodeType: 9,
        documentElement: { classList },
        createElement: () => ({}),
        createElementNS: () => ({}),
        createTextNode: () => ({}),
        createComment: () => ({}),
    };
    globalThis.window = {
        localStorage: {
            getItem: (key) => (storage.has(key) ? storage.get(key) : null),
            setItem: (key, value) => void storage.set(key, String(value)),
            removeItem: (key) => void storage.delete(key),
        },
        matchMedia: () => mediaQueryList,
    };

    return {
        storage,
        classList,
        setSystemDark(value) {
            systemDarkRef.value = value;
            for (const listener of listeners) listener({ matches: value });
        },
        listenerCount: () => listeners.size,
    };
}

/** Impor instance modul segar (state singleton di-reset lewat cache-busting query). */
async function importFreshTheme() {
    const url = new URL(`../../resources/js/composables/useTheme.ts?fresh=${importCounter++}`, import.meta.url);
    const module = await import(url.href);
    return module;
}

test('Light -> Dark langsung menambah class .dark dan menyimpan preferensi', async () => {
    const env = setupEnvironment({ storedTheme: 'light' });
    const { useTheme } = await importFreshTheme();

    const { theme, resolvedTheme, setTheme } = useTheme();
    assert.equal(resolvedTheme.value, 'light');
    assert.equal(env.classList.contains('dark'), false);

    setTheme('dark');

    // Sinkron: tidak perlu reload maupun menunggu flush.
    assert.equal(theme.value, 'dark');
    assert.equal(resolvedTheme.value, 'dark');
    assert.equal(env.classList.contains('dark'), true);
    assert.equal(env.storage.get('theme'), 'dark');
    // Listener preferensi OS tidak diperlukan pada mode eksplisit.
    assert.equal(env.listenerCount(), 0);
});

test('Dark -> Light langsung menghapus class .dark', async () => {
    const env = setupEnvironment({ storedTheme: 'dark' });
    const { useTheme } = await importFreshTheme();

    const { setTheme } = useTheme();
    assert.equal(env.classList.contains('dark'), true);

    setTheme('light');

    assert.equal(env.classList.contains('dark'), false);
    assert.equal(env.storage.get('theme'), 'light');
});

test('System mengikuti preferensi OS dan merespons perubahan', async () => {
    const env = setupEnvironment({ storedTheme: 'system', systemDark: false });
    const { useTheme } = await importFreshTheme();

    const { resolvedTheme, setTheme } = useTheme();
    assert.equal(resolvedTheme.value, 'light');
    assert.equal(env.classList.contains('dark'), false);
    assert.equal(env.listenerCount(), 1);

    // Perubahan preferensi OS langsung berdampak.
    env.setSystemDark(true);
    assert.equal(resolvedTheme.value, 'dark');
    assert.equal(env.classList.contains('dark'), true);

    env.setSystemDark(false);
    assert.equal(env.classList.contains('dark'), false);

    // Pindah ke mode eksplisit: tema tidak lagi dipengaruhi OS, listener dilepas.
    setTheme('dark');
    env.setSystemDark(false);
    assert.equal(env.classList.contains('dark'), true);
    assert.equal(env.listenerCount(), 0);

    // Kembali ke system: listener dipasang ulang tanpa duplikat.
    setTheme('system');
    assert.equal(env.listenerCount(), 1);
});

test('System eksplisit langsung menerapkan tema OS saat dipilih', async () => {
    const env = setupEnvironment({ storedTheme: 'light', systemDark: true });
    const { useTheme } = await importFreshTheme();

    const { setTheme } = useTheme();
    assert.equal(env.classList.contains('dark'), false);

    setTheme('system');

    assert.equal(env.classList.contains('dark'), true);
    assert.equal(env.listenerCount(), 1);
});

test('Pilihan tema tersimpan dan dipulihkan setelah refresh', async () => {
    const env1 = setupEnvironment({});
    const module1 = await importFreshTheme();
    module1.useTheme().setTheme('dark');
    assert.equal(env1.storage.get('theme'), 'dark');

    // "Refresh": modul & DOM segar, localStorage tetap berisi 'dark'.
    const env2 = setupEnvironment({ sharedStorage: env1.storage });
    const module2 = await importFreshTheme();
    const refreshed = module2.useTheme();

    assert.equal(refreshed.theme.value, 'dark');
    assert.equal(refreshed.resolvedTheme.value, 'dark');
    assert.equal(env2.classList.contains('dark'), true);
});

test('Regresi: watcher tema selamat dari disposal scope component (navigasi Inertia)', async () => {
    const env = setupEnvironment({ storedTheme: 'light' });
    const { effectScope } = await import('vue');
    const { useTheme } = await importFreshTheme();

    // Simulasi mount ThemeToggle: useTheme() terpanggil di dalam effect
    // scope component (seperti pada setup()).
    const componentScope = effectScope();
    let mounted;
    componentScope.run(() => {
        mounted = useTheme();
    });

    mounted.setTheme('dark');
    await nextFlush();
    assert.equal(env.classList.contains('dark'), true);

    // Navigasi Inertia: component lama unmount -> effect scope di-dispose.
    // (Pada bug lama, watcher `resolvedTheme` ikut mati di sini.)
    componentScope.stop();

    // Component baru di halaman berikutnya memanggil useTheme() lagi.
    const afterNavigation = useTheme();
    assert.equal(afterNavigation.theme.value, 'dark');

    afterNavigation.setTheme('light');
    await nextFlush();
    // Klik toggle harus tetap menyinkronkan class .dark setelah navigasi.
    assert.equal(env.classList.contains('dark'), false);

    afterNavigation.setTheme('dark');
    await nextFlush();
    assert.equal(env.classList.contains('dark'), true);
});

test('Preferensi tidak valid di localStorage jatuh ke system tanpa error', async () => {
    const env = setupEnvironment({ storedTheme: 'neon', systemDark: false });
    const { useTheme } = await importFreshTheme();

    const { theme, resolvedTheme } = useTheme();
    assert.equal(theme.value, 'system');
    assert.equal(resolvedTheme.value, 'light');
    assert.equal(env.classList.contains('dark'), false);
});
