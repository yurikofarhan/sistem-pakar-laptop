<template>
    <div class="min-h-screen bg-canvas dark:bg-canvas">
        <div class="bg-surface shadow-sm sm:rounded-lg p-6">
            <h1 class="text-3xl font-bold text-ink mb-4">
                Selamat Datang di Sistem Pakar Laptop
            </h1>
            <p class="text-ink-soft dark:text-[#BCCCDC]">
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
