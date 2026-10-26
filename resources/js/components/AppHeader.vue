<template>
    <nav class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Brand + nav desktop -->
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <Link :href="route('/')" class="text-xl font-bold text-indigo-600 dark:text-indigo-400">
                            Sistem Pakar Laptop
                        </Link>
                    </div>
                    <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                        <Link
                            :href="route('/')"
                            class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                            :class="$page.url === '/'
                                ? 'border-indigo-500 text-gray-900 dark:text-white'
                                : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Beranda
                        </Link>
                        <Link
                            :href="route('diagnostic-sessions.create')"
                            class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                            :class="$page.url.startsWith('/diagnostic-sessions/create')
                                ? 'border-indigo-500 text-gray-900 dark:text-white'
                                : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Mulai Konsultasi
                        </Link>
                        <Link
                            v-if="user"
                            :href="route('diagnostic-sessions.index')"
                            class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                            :class="isRiwayatActive
                                ? 'border-indigo-500 text-gray-900 dark:text-white'
                                : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Riwayat Diagnosis
                        </Link>
                        <Link
                            v-if="isAdmin"
                            :href="route('dashboard')"
                            class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                            :class="$page.url.startsWith('/admin')
                                ? 'border-indigo-500 text-gray-900 dark:text-white'
                                : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Admin
                        </Link>
                    </div>
                </div>

                <!-- Aksi desktop: tema + akun -->
                <div class="hidden sm:ml-6 sm:flex sm:items-center sm:space-x-4">
                    <ThemeToggle />
                    <template v-if="user">
                        <span
                            class="text-sm text-gray-600 dark:text-gray-400 max-w-[10rem] truncate"
                            :title="user.name"
                        >
                            {{ user.name }}
                        </span>
                        <button
                            type="button"
                            class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition-colors"
                        >
                            Daftar
                        </Link>
                    </template>
                </div>

                <!-- Tombol menu mobile -->
                <div class="-mr-2 flex items-center gap-2 sm:hidden">
                    <ThemeToggle />
                    <button
                        type="button"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500"
                        :aria-expanded="mobileMenuOpen"
                        aria-controls="app-mobile-menu"
                        :aria-label="mobileMenuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu mobile -->
        <div v-if="mobileMenuOpen" id="app-mobile-menu" class="sm:hidden">
            <div class="pt-2 pb-3 space-y-1">
                <Link
                    :href="route('/')"
                    class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                    :class="$page.url === '/'
                        ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                        : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    Beranda
                </Link>
                <Link
                    :href="route('diagnostic-sessions.create')"
                    class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                    :class="$page.url.startsWith('/diagnostic-sessions/create')
                        ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                        : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    Mulai Konsultasi
                </Link>
                <Link
                    v-if="user"
                    :href="route('diagnostic-sessions.index')"
                    class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                    :class="isRiwayatActive
                        ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                        : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    Riwayat Diagnosis
                </Link>
                <Link
                    v-if="isAdmin"
                    :href="route('dashboard')"
                    class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                    :class="$page.url.startsWith('/admin')
                        ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                        : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                >
                    Admin
                </Link>
                <template v-if="user">
                    <div class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 dark:text-gray-400">
                        {{ user.name }}
                    </div>
                    <button
                        type="button"
                        class="block w-full text-left pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </template>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="block pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                    >
                        Masuk
                    </Link>
                    <Link
                        :href="route('register')"
                        class="block pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-indigo-600 dark:text-indigo-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                    >
                        Daftar
                    </Link>
                </template>
            </div>
        </div>
    </nav>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ThemeToggle from '@/components/ThemeToggle.vue';

const page = usePage();
const mobileMenuOpen = ref(false);

const user = computed(() => page.props.auth.user as { id: number; name: string; email: string; is_admin?: boolean } | null);

// Hanya admin yang melihat tombol menuju panel admin.
const isAdmin = computed(() => user.value?.is_admin === true);

// Riwayat aktif kecuali halaman create (dicakup Mulai Konsultasi).
const isRiwayatActive = computed(
    () => page.url.startsWith('/diagnostic-sessions') && !page.url.startsWith('/diagnostic-sessions/create')
);

const logout = () => {
    router.post(route('logout'));
};
</script>
