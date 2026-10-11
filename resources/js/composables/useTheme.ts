import { computed, effectScope, ref, watch, type ComputedRef, type EffectScope, type Ref } from 'vue';
import type { ResolvedTheme, ThemePreference } from '@/types/theme';

/**
 * Composable tema global (Light/Dark/System).
 *
 * Kontrak:
 * - Preferensi disimpan di localStorage dengan kunci yang sama dengan script
 *   anti-FOUC di resources/views/app.blade.php ('theme').
 * - Class `.dark` diterapkan/dilepas pada <html>; dark variant Tailwind CSS
 *   memakai kelas tersebut (lihat @custom-variant di resources/css/app.css).
 * - `system` mengikuti preferensi OS dan diperbarui langsung saat berubah,
 *   selama pengguna memilih mode system.
 * - State bersifat singleton per aplikasi (Inertia SPA): semua pemanggilan
 *   useTheme() berbagi preferensi dan resolusi yang sama.
 */

/** Kunci persistensi di localStorage; HARUS sama dengan app.blade.php. */
export const THEME_STORAGE_KEY = 'theme';

const VALID_THEMES: ThemePreference[] = ['light', 'dark', 'system'];

const DARK_QUERY = '(prefers-color-scheme: dark)';

const theme = ref<ThemePreference>('system');

/**
 * Resolusi murni preferensi -> tema efektif. Dipanggil langsung (tanpa cache
 * computed) setiap kali class `.dark` harus disinkronkan, karena `matchMedia`
 * bukan sumber reaktif Vue.
 */
function resolveTheme(preference: ThemePreference): ResolvedTheme {
    if (preference !== 'system') {
        return preference;
    }

    return systemPrefersDark() ? 'dark' : 'light';
}

/** Pemicu invalidasi cache `resolvedTheme` saat preferensi OS berubah. */
const systemTick = ref(0);

/** Hasil resolusi untuk konsumsi UI; berubah saat `theme` atau preferensi OS berubah. */
const resolvedTheme = computed<ResolvedTheme>(() => {
    void systemTick.value; // dependency reaktif untuk perubahan matchMedia
    return resolveTheme(theme.value);
});

let initialized = false;
let themeScope: EffectScope | null = null;
let darkQuery: MediaQueryList | null = null;

function readStoredTheme(): ThemePreference {
    if (typeof window === 'undefined') {
        return 'system';
    }

    // Utamakan localStorage (bisa berisi pilihan terbaru); bila tidak bisa
    // diakses/kosong, pakai nilai awal yang ditulis script anti-FOUC.
    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY);
        if (stored !== null && VALID_THEMES.includes(stored as ThemePreference)) {
            return stored as ThemePreference;
        }
    } catch {
        // localStorage diblokir; lanjut ke fallback.
    }

    const initial = window.__THEME_INITIAL;
    return initial !== undefined && VALID_THEMES.includes(initial) ? initial : 'system';
}

function systemPrefersDark(): boolean {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }

    return window.matchMedia(DARK_QUERY).matches;
}

function applyResolvedTheme(resolved: ResolvedTheme): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.classList.toggle('dark', resolved === 'dark');
}

function onSystemThemeChange(): void {
    // Invalidasi cache computed + terapkan dari sumber segar: matchMedia
    // bukan dependency reaktif Vue, jadi resolusi dihitung langsung.
    systemTick.value += 1;
    applyResolvedTheme(resolveTheme(theme.value));
}

function watchSystemPreference(): void {
    if (
        typeof window === 'undefined' ||
        typeof window.matchMedia !== 'function' ||
        darkQuery !== null
    ) {
        return;
    }

    darkQuery = window.matchMedia(DARK_QUERY);

    // Safari lama hanya punya addListener/removeListener.
    if (typeof darkQuery.addEventListener === 'function') {
        darkQuery.addEventListener('change', onSystemThemeChange);
    } else {
        darkQuery.addListener(onSystemThemeChange);
    }
}

function unwatchSystemPreference(): void {
    if (darkQuery === null) {
        return;
    }

    if (typeof darkQuery.removeEventListener === 'function') {
        darkQuery.removeEventListener('change', onSystemThemeChange);
    } else {
        darkQuery.removeListener(onSystemThemeChange);
    }

    darkQuery = null;
}

/** Listener sistem hanya diperlukan saat preferensi 'system'. */
function syncSystemWatcher(): void {
    if (theme.value === 'system') {
        watchSystemPreference();
    } else {
        unwatchSystemPreference();
    }
}

function initTheme(): void {
    if (initialized || typeof window === 'undefined') {
        return;
    }

    initialized = true;
    theme.value = readStoredTheme();

    // Detached scope: watcher harus bertahan lintas navigasi Inertia.
    // Bila watcher dibuat biasa di dalam setup() component ThemeToggle,
    // ia menempel effect scope component itu — saat navigasi, component
    // lama unmount -> scope di-dispose -> watcher mati dan klik toggle
    // berikutnya tidak lagi menyinkronkan class `.dark`.
    themeScope = effectScope(true);
    themeScope.run(() => {
        watch(resolvedTheme, (value) => applyResolvedTheme(value), { immediate: true });
    });

    syncSystemWatcher();
}

/** Ubah preferensi: update state reaktif, persist, lalu terapkan class segera. */
function setTheme(value: ThemePreference): void {
    if (!VALID_THEMES.includes(value)) {
        return;
    }

    theme.value = value;

    try {
        window.localStorage.setItem(THEME_STORAGE_KEY, value);
    } catch {
        // Persistensi gagal (private mode/diblokir): tema tetap berlaku sesi ini.
    }

    syncSystemWatcher();

    // Sinkronkan class `.dark` langsung (tidak menunggu flush watcher):
    // klik Light/Dark harus langsung terlihat tanpa reload.
    applyResolvedTheme(resolveTheme(theme.value));
}

export interface UseTheme {
    /** Preferensi pengguna: 'light' | 'dark' | 'system'. */
    theme: Ref<ThemePreference>;
    /** Hasil resolusi preferensi + preferensi OS; ini yang dirender. */
    resolvedTheme: ComputedRef<ResolvedTheme>;
    /** Ubah preferensi (langsung persist ke localStorage + terapkan class). */
    setTheme: (value: ThemePreference) => void;
}

export function useTheme(): UseTheme {
    initTheme();

    return {
        theme,
        resolvedTheme,
        setTheme,
    };
}
