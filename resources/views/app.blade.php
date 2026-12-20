<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Sistem Pakar Pemilihan Spesifikasi Laptop</title>
    <script>
        /*
         * Anti-FOUC tema: berjalan sebelum CSS/apan pun dirender.
         * Menentukan tema efektif dari preferensi tersimpan (localStorage)
         * dan menyimpannya di window.__THEME_INITIAL agar composable
         * useTheme() di resources/js/composables/useTheme.ts konsisten.
         * Kunci 'theme' harus sama dengan THEME_STORAGE_KEY pada composable.
         */
        (function () {
            var STORAGE_KEY = 'theme';
            var VALID = ['light', 'dark', 'system'];

            try {
                var stored = localStorage.getItem(STORAGE_KEY);
                var theme = VALID.indexOf(stored) !== -1 ? stored : 'system';
                var dark =
                    theme === 'dark' ||
                    (theme === 'system' &&
                        typeof window.matchMedia === 'function' &&
                        window.matchMedia('(prefers-color-scheme: dark)').matches);

                window.__THEME_INITIAL = theme;

                if (dark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (error) {
                /* localStorage/matchMedia tidak tersedia: biarkan media query Tailwind bekerja. */
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
</head>
<body>
    @inertia
</body>
</html>
