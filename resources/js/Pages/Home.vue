<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Auth Header -->
            <div class="flex justify-end items-center gap-4 mb-4">
                <ThemeToggle />
                <div v-if="$page.props.auth.user" class="flex items-center gap-4">
                    <span class="text-sm text-gray-600 dark:text-gray-400">
                        {{ $page.props.auth.user.name }}
                    </span>
                    <form @submit.prevent="logout">
                        <button
                            type="submit"
                            class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200"
                        >
                            Logout
                        </button>
                    </form>
                </div>
                <div v-else class="flex gap-4">
                    <inertia-link
                        :href="route('login')"
                        class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200"
                    >
                        Masuk
                    </inertia-link>
                    <inertia-link
                        :href="route('register')"
                        class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300"
                    >
                        Daftar
                    </inertia-link>
                </div>
            </div>
            
            <div class="text-center">
                <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">
                    Sistem Pakar Pemilihan Laptop
                </h1>
                <p class="text-lg text-gray-600 dark:text-gray-300 mb-8 max-w-2xl mx-auto">
                    Aplikasi ini membantu mahasiswa memilih laptop yang tepat berdasarkan kebutuhan akademik dan penggunaan pribadi.
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-4">
                    <inertia-link
                        :href="route('diagnostic-sessions.create')"
                        class="px-6 py-3 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                    >
                        Mulai Konsultasi
                    </inertia-link>
                    <inertia-link
                        :href="route('diagnostic-sessions.index')"
                        class="px-6 py-3 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors"
                    >
                        Lihat Riwayat
                    </inertia-link>
                </div>
            </div>

            <div class="mt-16 grid gap-8 md:grid-cols-3">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <div class="w-12 h-12 bg-indigo-100 dark:bg-indigo-900 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                        Proses Cepat
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400">
                        Hanya perlu beberapa menit untuk mendapatkan rekomendasi laptop yang sesuai dengan kebutuhan Anda.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                        Rekomendasi Akurat
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400">
                        Sistem pakar menggunakan aturan logika untuk merekomendasikan laptop terbaik berdasarkan spesifikasi dan kebutuhan Anda.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                        Spesifikasi Lengkap
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400">
                        Detail spesifikasi laptop mencakup processor, RAM, penyimpanan, graphics, berat, dan kapasitas baterai.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import ThemeToggle from '@/components/ThemeToggle.vue';

defineProps<{
    title?: string;
}>();

const logout = () => {
    router.post(route('logout'));
};
</script>
