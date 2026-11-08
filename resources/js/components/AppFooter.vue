<template>
    <footer class="border-t border-line bg-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-1 text-sm text-ink-soft">
            <p>&copy; {{ year }} Sistem Pakar Pemilihan Spesifikasi Laptop</p>
            <p>Rekomendasi spesifikasi laptop mahasiswa berbasis Forward Chaining.</p>
        </div>
    </footer>
</template>

<script setup lang="ts">
const year = new Date().getFullYear();
</script>
