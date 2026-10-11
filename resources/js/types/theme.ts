/** Preferensi tema pengguna: pilihan eksplisit atau mengikuti sistem. */
export type ThemePreference = 'light' | 'dark' | 'system';

/** Hasil resolusi preferensi menjadi tema yang benar-benar dirender. */
export type ResolvedTheme = 'light' | 'dark';

declare global {
    interface Window {
        /** Preferensi tema awal yang ditulis script anti-FOUC di app.blade.php. */
        __THEME_INITIAL?: ThemePreference;
    }
}
