<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-4">
                Selamat Datang di Sistem Pakar Laptop
            </h1>
            <p class="text-gray-600 dark:text-gray-300">
                Aplikasi ini dibangun dengan Laravel 13, Vue 3, Inertia.js, dan Tailwind CSS.
            </p>
        </div>
    </div>
</template>

<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>
