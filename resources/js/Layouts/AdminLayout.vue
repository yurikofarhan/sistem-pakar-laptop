<template>
    <div class="min-h-screen bg-canvas">
        <!-- Overlay drawer mobile -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-40 bg-black/40 lg:hidden"
            aria-hidden="true"
            @click="mobileOpen = false"
        ></div>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex flex-col border-r border-line bg-surface transition-all duration-200"
            :class="[
                collapsed ? 'lg:w-20' : 'lg:w-64',
                mobileOpen ? 'w-64 translate-x-0' : 'w-64 -translate-x-full lg:translate-x-0',
            ]"
        >
            <!-- Brand -->
            <div class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-4">
                <Link :href="homeHref" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="12" rx="2" />
                        <path d="M2 20h20" />
                    </svg>
                </Link>
                <div v-if="!collapsed" class="min-w-0">
                    <p class="truncate text-sm font-bold tracking-tight text-ink">Sistem Pakar Laptop</p>
                    <p class="truncate text-xs text-ink-soft">{{ panelLabel }}</p>
                </div>
                <button
                    type="button"
                    class="ml-auto rounded-lg p-1.5 text-ink-soft hover:bg-canvas lg:hidden"
                    aria-label="Tutup menu"
                    @click="mobileOpen = false"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12" stroke-linecap="round" /></svg>
                </button>
            </div>

            <!-- Menu -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-4">
                <p v-if="!collapsed" class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-muted">
                    Menu Utama
                </p>
                <template v-for="item in menu" :key="item.label">
                    <div v-if="item.children" class="space-y-1">
                        <button
                            type="button"
                            class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium transition-colors"
                            :class="isGuideSectionActive
                                ? 'bg-primary-soft text-primary'
                                : 'text-ink-soft hover:bg-canvas hover:text-ink dark:hover:bg-[#334e68]'"
                            :aria-expanded="guideOpen"
                            :title="collapsed ? item.label : undefined"
                            @click="guideOpen = !guideOpen"
                        >
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path v-for="(d, index) in item.icon" :key="index" :d="d" />
                            </svg>
                            <span v-if="!collapsed" class="flex-1 truncate">{{ item.label }}</span>
                            <svg v-if="!collapsed" class="h-4 w-4 transition-transform" :class="guideOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <div v-if="guideOpen && !collapsed" class="ml-5 space-y-1 border-l border-line pl-3">
                            <Link
                                v-for="child in item.children"
                                :key="child.label"
                                :href="child.href"
                                class="block rounded-lg px-3 py-2 text-sm transition-colors"
                                :class="isActive(child)
                                    ? 'bg-primary-soft text-primary font-semibold'
                                    : 'text-ink-soft hover:bg-canvas hover:text-ink dark:hover:bg-[#334e68]'"
                                @click="mobileOpen = false"
                            >
                                {{ child.label }}
                            </Link>
                        </div>
                    </div>
                    <Link
                        v-else
                        :href="item.href"
                        :class="isActive(item)
                            ? 'bg-primary-soft text-primary'
                            : 'text-ink-soft hover:bg-canvas hover:text-ink dark:hover:bg-[#334e68]'"
                        class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors"
                        :title="collapsed ? item.label : undefined"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path v-for="(d, index) in item.icon" :key="index" :d="d" />
                        </svg>
                        <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                    </Link>
                </template>
            </nav>

            <!-- Footer sidebar -->
            <div class="border-t border-line p-2">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-soft hover:bg-canvas dark:hover:bg-[#334e68]"
                    :title="collapsed ? 'Perluas sidebar' : 'Perkecil sidebar'"
                    @click="toggleCollapsed"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path :d="collapsed ? 'm9 18 6-6-6-6' : 'm15 18-6-6 6-6'" />
                    </svg>
                    <span v-if="!collapsed">Perkecil</span>
                </button>
            </div>
        </aside>

        <!-- Area konten -->
        <div class="transition-all duration-200" :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-surface/95 px-4 backdrop-blur sm:px-6">
                <button
                    type="button"
                    class="rounded-lg p-2 text-ink-soft hover:bg-canvas lg:hidden"
                    aria-label="Buka menu"
                    @click="mobileOpen = true"
                >
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" /></svg>
                </button>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-ink">{{ pageTitle }}</p>
                    <p class="hidden truncate text-xs text-ink-soft sm:block">{{ panelLabel }}</p>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    <Link
                        :href="route('/')"
                        class="hidden rounded-lg px-3 py-2 text-sm font-medium text-ink-soft hover:bg-canvas hover:text-ink sm:inline-flex dark:hover:bg-[#334e68]"
                    >
                        Lihat Situs
                    </Link>
                    <ThemeToggle />
                    <div class="relative" ref="profileRef">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-xl border border-line bg-surface px-2.5 py-1.5 text-sm font-medium text-ink hover:bg-canvas dark:hover:bg-[#334e68]"
                            :aria-expanded="profileOpen"
                            @click="profileOpen = !profileOpen"
                        >
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-soft text-xs font-bold text-primary">
                                {{ initials }}
                            </span>
                            <span class="hidden max-w-[8rem] truncate sm:block">{{ user?.name }}</span>
                            <svg class="h-4 w-4 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>

                        <div v-if="profileOpen" class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-line bg-surface shadow-lg">
                            <div class="border-b border-line px-4 py-3">
                                <p class="truncate text-sm font-semibold text-ink">{{ user?.name }}</p>
                                <p class="truncate text-xs text-ink-soft">{{ user?.email }}</p>
                                <span class="mt-2 inline-flex rounded-full bg-primary-soft px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-primary">
                                    {{ roleLabel }}
                                </span>
                            </div>
                            <div class="p-1.5">
                                <Link :href="homeHref" class="flex items-center rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]">
                                    Kembali ke Panel
                                </Link>
                                <Link :href="route('/')" class="flex items-center rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]">
                                    Halaman Publik
                                </Link>
                                <Link :href="route('profile.edit')" class="flex items-center rounded-lg px-3 py-2 text-sm text-ink hover:bg-canvas dark:hover:bg-[#334e68]">
                                    Profil Saya
                                </Link>
                                <button type="button" class="flex w-full items-center rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20" @click="logout">
                                    Keluar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="px-4 py-6 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ThemeToggle from '@/components/ThemeToggle.vue';

interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'teknisi' | 'mahasiswa';
    can_access_admin?: boolean;
    can_access_teknisi?: boolean;
}

interface MenuChild {
    label: string;
    href: string;
    match: string;
    exact?: boolean;
}

interface MenuItem {
    label: string;
    href?: string;
    icon: string[];
    match: string;
    exact?: boolean;
    children?: MenuChild[];
}

const page = usePage();
const mobileOpen = ref(false);
const profileOpen = ref(false);
const profileRef = ref<HTMLElement | null>(null);
const collapsed = ref(false);
const guideOpen = ref(['/admin/access-guide', '/admin/laptop-guide', '/admin/rule-guide', '/admin/consultation-guide'].some((path) => page.url.startsWith(path)));

const user = computed(() => (page.props.auth?.user as AuthUser | null) ?? null);
const isTeknisiPanel = computed(() => page.url.startsWith('/teknisi'));
const panelLabel = computed(() => (isTeknisiPanel.value ? 'Panel Teknisi' : 'Panel Admin'));
const roleLabel = computed(() => (isTeknisiPanel.value ? 'Teknisi' : 'Admin'));
const homeHref = computed(() => (isTeknisiPanel.value ? route('teknisi.dashboard') : route('dashboard')));

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .map((part) => part.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase()
);

const adminMenu: MenuItem[] = [
    { label: 'Dashboard', href: route('dashboard'), match: '/admin', exact: true, icon: ['M3 12h7V3H3v9Z', 'M14 21h7v-9h-7v9Z', 'M14 3h7v6h-7V3Z', 'M3 21h7v-6H3v6Z'] },
    { label: 'Spesifikasi Laptop', href: route('admin.laptops.index'), match: '/admin/laptops', icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'] },
    { label: 'Verifikasi Spesifikasi', href: route('admin.verifications.index'), match: '/admin/verifications', icon: ['M9 12l2 2 4-4', 'M12 3 4 6v6c0 5 3.4 8.5 8 9 4.6-.5 8-4 8-9V6l-8-3Z'] },
    { label: 'Kelola Pertanyaan', href: route('admin.questions.index'), match: '/admin/questions', icon: ['M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01', 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'] },
    { label: 'Manajemen Aturan', href: route('admin.rules.index'), match: '/admin/rules', icon: ['M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2', 'M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2', 'M9 12h6M9 16h6'] },
    { label: 'Simulasi Forward Chaining', href: route('admin.simulation.index'), match: '/admin/simulation', icon: ['M13 2 3 14h7l-1 8 10-12h-7l1-8Z'] },
    { label: 'Validasi Knowledge Base', href: route('admin.kb-validation.index'), match: '/admin/kb-validation', icon: ['M9 12l2 2 4-4', 'M12 3 4 6v6c0 5 3.4 8.5 8 9 4.6-.5 8-4 8-9V6l-8-3Z'] },
    { label: 'Riwayat Diagnosis', href: route('admin.sessions.index'), match: '/admin/sessions', icon: ['M12 8v4l3 3', 'M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9Z'] },
    { label: 'Manajemen Pengguna', href: route('admin.users.index'), match: '/admin/users', icon: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'] },
    {
        label: 'Panduan',
        href: route('admin.access-guide'),
        match: '/admin/access-guide',
        icon: ['M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z', 'M9 12l2 2 4-4'],
        children: [
            { label: 'Panduan Hak Akses', href: route('admin.access-guide'), match: '/admin/access-guide' },
            { label: 'Panduan Pengelolaan Laptop', href: route('admin.laptop-guide'), match: '/admin/laptop-guide' },
            { label: 'Panduan Rule & Validasi', href: route('admin.rule-guide'), match: '/admin/rule-guide' },
            { label: 'Panduan Konsultasi', href: route('admin.consultation-guide'), match: '/admin/consultation-guide' },
        ],
    },
];

const teknisiMenu: MenuItem[] = [
    { label: 'Dashboard', href: route('teknisi.dashboard'), match: '/teknisi', exact: true, icon: ['M3 12h7V3H3v9Z', 'M14 21h7v-9h-7v9Z', 'M14 3h7v6h-7V3Z', 'M3 21h7v-6H3v6Z'] },
    { label: 'Spesifikasi Laptop', href: route('teknisi.laptops.index'), match: '/teknisi/laptops', icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'] },
    { label: 'Pengajuan Verifikasi', href: route('teknisi.submissions.index'), match: '/teknisi/submissions', icon: ['M12 5v14M5 12h14'] },
    { label: 'Riwayat Pengajuan', href: route('teknisi.verifications.history'), match: '/teknisi/verification-history', icon: ['M3 3v5h5', 'M3.05 13A9 9 0 1 0 6 5.3L3 8', 'M12 7v5l3 2'] },
    { label: 'Panduan', href: route('teknisi.guide'), match: '/teknisi/guide', icon: ['M4 19.5A2.5 2.5 0 0 1 6.5 17H20', 'M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z'] },
];

const menu = computed(() => (isTeknisiPanel.value ? teknisiMenu : adminMenu));

const isActive = (item: MenuChild | MenuItem): boolean => {
    if (item.exact) return page.url === item.match;
    return page.url.startsWith(item.match);
};

const isGuideSectionActive = computed(() =>
    adminMenu.find((item) => item.children)?.children?.some((child) => isActive(child)) ?? false
);

const pageTitle = computed(() => {
    const current = menu.value.find((item) =>
        item.children ? item.children.some((child) => isActive(child)) : isActive(item)
    );
    if (current?.children) {
        return current.children.find((child) => isActive(child))?.label ?? current.label;
    }
    return current?.label ?? panelLabel.value;
});

const toggleCollapsed = () => {
    collapsed.value = !collapsed.value;
    localStorage.setItem('admin-sidebar-collapsed', collapsed.value ? '1' : '0');
};

const logout = () => router.post(route('logout'));

const onDocumentClick = (event: MouseEvent) => {
    if (profileRef.value && !profileRef.value.contains(event.target as Node)) {
        profileOpen.value = false;
    }
};

onMounted(() => {
    collapsed.value = localStorage.getItem('admin-sidebar-collapsed') === '1';
    document.addEventListener('click', onDocumentClick);
});
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));

watch(() => page.url, () => {
    mobileOpen.value = false;
    profileOpen.value = false;
    if (isGuideSectionActive.value) {
        guideOpen.value = true;
    }
});
</script>
