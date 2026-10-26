<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        <nav class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <div class="flex-shrink-0 flex items-center">
                            <inertia-link :href="route('dashboard')" class="text-xl font-bold text-indigo-600 dark:text-indigo-400">
                                Admin Panel
                            </inertia-link>
                        </div>
                        <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                            <inertia-link
                                :href="route('dashboard')"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                                :class="$page.url === '/admin'
                                    ? 'border-indigo-500 text-gray-900 dark:text-white'
                                    : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                            >
                                Dashboard
                            </inertia-link>
                            <inertia-link
                                :href="route('admin.laptops.index')"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                                :class="$page.url.startsWith('/admin/laptops')
                                    ? 'border-indigo-500 text-gray-900 dark:text-white'
                                    : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                            >
                                Laptop
                            </inertia-link>
                            <inertia-link
                                :href="route('admin.rules.index')"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                                :class="$page.url.startsWith('/admin/rules')
                                    ? 'border-indigo-500 text-gray-900 dark:text-white'
                                    : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                            >
                                Aturan
                            </inertia-link>
                            <inertia-link
                                :href="route('admin.sessions.index')"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                                :class="$page.url.startsWith('/admin/sessions')
                                    ? 'border-indigo-500 text-gray-900 dark:text-white'
                                    : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                            >
                                Diagnosis
                            </inertia-link>
                            <inertia-link
                                :href="route('admin.users.index')"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium"
                                :class="$page.url.startsWith('/admin/users')
                                    ? 'border-indigo-500 text-gray-900 dark:text-white'
                                    : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 dark:hover:border-gray-600 hover:text-gray-700 dark:hover:text-gray-300'"
                            >
                                Pengguna
                            </inertia-link>
                        </div>
                    </div>
                    <div class="hidden sm:ml-6 sm:flex sm:items-center">
                        <ThemeToggle class="mr-4" />
                        <div class="text-sm text-gray-600 dark:text-gray-400 mr-4">
                            {{ $page.props.auth.user?.name }}
                        </div>
                        <inertia-link
                            :href="route('/')"
                            class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 mr-4"
                        >
                            Lihat Situs
                        </inertia-link>
                        <form @submit.prevent="logout">
                            <button
                                type="submit"
                                class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                    <!-- Mobile menu button -->
                    <div class="-mr-2 flex items-center sm:hidden">
                        <button
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500"
                        >
                            <span class="sr-only">Open main menu</span>
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile menu -->
            <div v-if="mobileMenuOpen" class="sm:hidden">
                <div class="pt-2 pb-3 space-y-1">
                    <inertia-link
                        :href="route('dashboard')"
                        class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                        :class="$page.url === '/admin'
                            ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                            : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                    >
                        Dashboard
                    </inertia-link>
                    <inertia-link
                        :href="route('admin.laptops.index')"
                        class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                        :class="$page.url.startsWith('/admin/laptops')
                            ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                            : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                    >
                        Laptop
                    </inertia-link>
                    <inertia-link
                        :href="route('admin.rules.index')"
                        class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                        :class="$page.url.startsWith('/admin/rules')
                            ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                            : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                    >
                        Aturan
                    </inertia-link>
                    <inertia-link
                        :href="route('admin.sessions.index')"
                        class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                        :class="$page.url.startsWith('/admin/sessions')
                            ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                            : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                    >
                        Diagnosis
                    </inertia-link>
                    <inertia-link
                        :href="route('admin.users.index')"
                        class="block pl-3 pr-4 py-2 border-l-4 text-base font-medium"
                        :class="$page.url.startsWith('/admin/users')
                            ? 'border-indigo-500 text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/50'
                            : 'border-transparent text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                    >
                        Pengguna
                    </inertia-link>
                    <inertia-link
                        :href="route('/')"
                        class="block pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                    >
                        Lihat Situs
                    </inertia-link>
                    <form @submit.prevent="logout">
                        <button
                            type="submit"
                            class="block w-full text-left pl-3 pr-4 py-2 border-l-4 border-transparent text-base font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                        >
                            Logout
                        </button>
                    </form>
                    <div class="px-4 pt-2">
                        <ThemeToggle />
                    </div>
                </div>
            </div>
        </nav>

        <main>
            <slot />
        </main>
    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import ThemeToggle from '@/components/ThemeToggle.vue';

const mobileMenuOpen = ref(false);

const logout = () => {
    router.post(route('logout'));
};
</script>