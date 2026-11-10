<template>
    <header class="sticky top-0 z-40 border-b border-line bg-surface/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <!-- Brand -->
            <div class="flex items-center gap-8">
                <Link :href="route('/')" class="flex items-center gap-2.5 shrink-0">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary text-white shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="12" rx="2" />
                            <path d="M2 20h20" />
                        </svg>
                    </span>
                    <span class="text-base font-bold tracking-tight text-ink">
                        Sistem Pakar Laptop
                    </span>
                </Link>

                <!-- Nav desktop -->
                <nav class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        class="rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="item.active
                            ? 'bg-primary-soft text-primary'
                            : 'text-ink-soft hover:bg-canvas hover:text-ink dark:hover:bg-[#334e68]'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>

            <!-- Aksi desktop -->
            <div class="hidden items-center gap-3 md:flex">
                <ThemeToggle />

                <template v-if="user">
                    <div class="relative" ref="profileRef">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-xl border border-line bg-surface px-2.5 py-1.5 text-sm font-medium text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                            :aria-expanded="profileOpen"
                            aria-haspopup="menu"
                            @click="profileOpen = !profileOpen"
                        >
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-soft text-xs font-bold text-primary">
                                {{ initials }}
                            </span>
                            <span class="max-w-[9rem] truncate">{{ user.name }}</span>
                            <svg class="h-4 w-4 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <div
                            v-if="profileOpen"
                            class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-line bg-surface shadow-lg"
                            role="menu"
                        >
                            <div class="border-b border-line px-4 py-3">
                                <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                                <p class="truncate text-xs text-ink-soft">{{ user.email }}</p>
                                <span class="mt-2 inline-flex rounded-full bg-primary-soft px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-primary">
                                    {{ roleLabel }}
                                </span>
                            </div>
                            <div class="p-1.5">
                                <Link
                                    v-if="panelHref"
                                    :href="panelHref"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                                    role="menuitem"
                                >
                                    Halaman {{ roleLabel }}
                                </Link>
                                <Link
                                    :href="route('profile.edit')"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                                    role="menuitem"
                                >
                                    Profil Saya
                                </Link>
                                <Link
                                    :href="route('diagnostic-sessions.index')"
                                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                                    role="menuitem"
                                >
                                    Riwayat Diagnosis
                                </Link>
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20"
                                    role="menuitem"
                                    @click="logout"
                                >
                                    Keluar
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <Link :href="route('login')" class="rounded-lg px-3 py-2 text-sm font-medium text-ink-soft hover:text-ink">
                        Masuk
                    </Link>
                    <Link
                        :href="route('register')"
                        class="rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover"
                    >
                        Daftar
                    </Link>
                </template>
            </div>

            <!-- Mobile -->
            <div class="flex items-center gap-2 md:hidden">
                <ThemeToggle />
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-ink-soft hover:bg-canvas dark:hover:bg-[#334e68]"
                    :aria-expanded="mobileOpen"
                    aria-controls="public-mobile-menu"
                    :aria-label="mobileOpen ? 'Tutup menu' : 'Buka menu'"
                    @click="mobileOpen = !mobileOpen"
                >
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path v-if="!mobileOpen" d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" />
                        <path v-else d="M6 18 18 6M6 6l12 12" stroke-linecap="round" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Menu mobile -->
        <div v-if="mobileOpen" id="public-mobile-menu" class="border-t border-line bg-surface md:hidden">
            <nav class="space-y-1 px-4 py-3">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    class="block rounded-lg px-3 py-2 text-base font-medium"
                    :class="item.active ? 'bg-primary-soft text-primary' : 'text-ink-soft hover:bg-canvas dark:hover:bg-[#334e68]'"
                >
                    {{ item.label }}
                </Link>
                <template v-if="user">
                    <div class="my-2 border-t border-line"></div>
                    <p class="px-3 pt-1 text-xs uppercase tracking-wide text-muted">{{ roleLabel }}</p>
                    <p class="truncate px-3 py-1 text-sm font-semibold text-ink">{{ user.name }}</p>
                    <Link
                        v-if="panelHref"
                        :href="panelHref"
                        class="block rounded-lg px-3 py-2 text-base font-medium text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                    >
                        Panel {{ roleLabel }}
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="block rounded-lg px-3 py-2 text-base font-medium text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                    >
                        Profil Saya
                    </Link>
                    <button
                        type="button"
                        class="block w-full rounded-lg px-3 py-2 text-left text-base font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </template>
                <template v-else>
                    <div class="my-2 border-t border-line"></div>
                    <Link :href="route('login')" class="block rounded-lg px-3 py-2 text-base font-medium text-ink-soft hover:bg-canvas">
                        Masuk
                    </Link>
                    <Link :href="route('register')" class="block rounded-lg px-3 py-2 text-base font-semibold text-primary hover:bg-canvas">
                        Daftar
                    </Link>
                </template>
            </nav>
        </div>
    </header>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ThemeToggle from '@/components/ThemeToggle.vue';

interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'teknisi' | 'mahasiswa';
    is_admin?: boolean;
    can_access_admin?: boolean;
    can_access_teknisi?: boolean;
}

const page = usePage();
const mobileOpen = ref(false);
const profileOpen = ref(false);
const profileRef = ref<HTMLElement | null>(null);

const user = computed(() => (page.props.auth?.user as AuthUser | null) ?? null);

const roleLabel = computed(() => {
    switch (user.value?.role) {
        case 'admin':
            return 'Admin';
        case 'teknisi':
            return 'Teknisi';
        default:
            return 'Mahasiswa';
    }
});

const panelHref = computed(() => {
    if (user.value?.can_access_admin) return route('dashboard');
    if (user.value?.can_access_teknisi) return route('teknisi.dashboard');
    return null;
});

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .map((part) => part.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase()
);

const isRiwayatActive = computed(
    () => page.url.startsWith('/diagnostic-sessions') && !page.url.startsWith('/diagnostic-sessions/create')
);

const navItems = computed(() => [
    { label: 'Beranda', href: route('/'), active: page.url === '/' },
    {
        label: 'Mulai Konsultasi',
        href: route('diagnostic-sessions.create'),
        active: page.url.startsWith('/diagnostic-sessions/create'),
    },
    ...(user.value
        ? [{ label: 'Riwayat Diagnosis', href: route('diagnostic-sessions.index'), active: isRiwayatActive.value }]
        : []),
]);

const logout = () => router.post(route('logout'));

const onDocumentClick = (event: MouseEvent) => {
    if (profileRef.value && !profileRef.value.contains(event.target as Node)) {
        profileOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', onDocumentClick));
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));
</script>
