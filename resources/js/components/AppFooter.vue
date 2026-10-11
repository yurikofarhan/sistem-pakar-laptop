<template>
    <footer class="border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-1 text-sm text-gray-500 dark:text-gray-400">
            <p>&copy; {{ year }} Sistem Pakar Pemilihan Laptop</p>
            <p>Rekomendasi spesifikasi laptop mahasiswa berbasis Forward Chaining.</p>
        </div>
    </footer>
</template>

<script setup lang="ts">
const year = new Date().getFullYear();
</script>
