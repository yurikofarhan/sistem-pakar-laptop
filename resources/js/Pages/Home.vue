<template>
    <AppLayout>
        <!-- Hero -->
        <section class="relative overflow-hidden bg-white dark:bg-[#102a43]">
            <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-primary/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-primary/5 blur-3xl"></div>

            <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-8 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-10">
                <div>
                    <!-- Badge "Sistem Pakar" kecil di atas judul -->
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary dark:bg-primary/20">
                        Sistem Pakar
                    </span>

                    <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight text-ink dark:text-white sm:text-5xl">
                        Pemilihan Spesifikasi Laptop untuk Mahasiswa
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-soft dark:text-white/70 sm:text-lg">
                        Dapatkan rekomendasi spesifikasi laptop yang sesuai dengan kebutuhan kuliah, tugas, hingga aktivitas lainnya menggunakan metode Forward Chaining.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <Link
                            :href="route('diagnostic-sessions.create')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary-hover"
                        >
                            Mulai Konsultasi
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </Link>
                        <Link
                            :href="user ? route('diagnostic-sessions.index') : route('login')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-surface px-6 py-3 text-sm font-semibold text-ink transition-colors hover:bg-canvas dark:border-white/20 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                        >
                            Lihat Riwayat
                        </Link>
                    </div>

                    <!-- 3 feature cards kecil horizontal -->
                    <div class="mt-7 grid max-w-xl grid-cols-3 gap-3 sm:mt-8">
                        <div v-for="feature in heroFeatures" :key="feature.label" class="rounded-xl border border-line bg-surface/80 p-3 dark:border-white/10 dark:bg-white/5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary dark:bg-primary/20">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path v-for="(d, i) in feature.icon" :key="i" :d="d" />
                                </svg>
                            </span>
                            <p class="mt-2 text-xs font-semibold text-ink dark:text-white">{{ feature.label }}</p>
                            <p class="mt-0.5 text-xs text-ink-soft dark:text-white/60">{{ feature.desc }}</p>
                        </div>
                    </div>
                </div>

                <!-- Ilustrasi / gambar laptop -->
                <div class="relative flex items-center justify-center">
                    <div class="card-surface rounded-3xl p-6 shadow-xl shadow-primary/5 sm:p-8 dark:bg-[#1b3a55]">
                        <div class="rounded-2xl bg-canvas p-4 dark:bg-[#243b53]">
                            <svg viewBox="0 0 560 360" class="h-auto w-full" role="img" aria-label="Ilustrasi laptop dengan dashboard rekomendasi">
                                <rect x="70" y="40" width="420" height="250" rx="16" fill="#102A43" />
                                <rect x="86" y="56" width="388" height="218" rx="10" fill="#F0F4F8" />
                                <rect x="86" y="56" width="388" height="34" rx="10" fill="#D9E2EC" />
                                <circle cx="106" cy="73" r="5" fill="#EF4444" />
                                <circle cx="122" cy="73" r="5" fill="#F59E0B" />
                                <circle cx="138" cy="73" r="5" fill="#22C55E" />
                                <rect x="104" y="108" width="120" height="10" rx="5" fill="#829AB1" />
                                <rect x="104" y="128" width="86" height="8" rx="4" fill="#BCCCDC" />
                                <rect x="104" y="156" width="160" height="96" rx="10" fill="#FFFFFF" stroke="#BCCCDC" />
                                <rect x="120" y="174" width="76" height="8" rx="4" fill="#2563EB" />
                                <rect x="120" y="192" width="126" height="7" rx="3.5" fill="#BCCCDC" />
                                <rect x="120" y="208" width="104" height="7" rx="3.5" fill="#BCCCDC" />
                                <rect x="120" y="228" width="64" height="12" rx="6" fill="#DBEAFE" />
                                <rect x="284" y="108" width="174" height="144" rx="10" fill="#FFFFFF" stroke="#BCCCDC" />
                                <rect x="300" y="126" width="92" height="9" rx="4.5" fill="#102A43" />
                                <rect x="300" y="146" width="140" height="7" rx="3.5" fill="#BCCCDC" />
                                <rect x="300" y="162" width="120" height="7" rx="3.5" fill="#BCCCDC" />
                                <rect x="300" y="186" width="142" height="48" rx="8" fill="#F0F4F8" />
                                <rect x="312" y="200" width="60" height="8" rx="4" fill="#486581" />
                                <rect x="312" y="216" width="94" height="7" rx="3.5" fill="#829AB1" />
                                <rect x="238" y="290" width="84" height="10" rx="5" fill="#102A43" />
                                <rect x="60" y="300" width="440" height="14" rx="7" fill="#243B53" />
                            </svg>
                        </div>

                        <div class="mt-4 flex items-center justify-between rounded-2xl border border-line bg-surface px-4 py-3 dark:border-white/10 dark:bg-white/5">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-ink dark:text-white">Rekomendasi siap</p>
                                    <p class="text-xs text-ink-soft dark:text-white/60">Berdasarkan kebutuhan Anda</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">Sesuai</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Fitur -->
        <section class="border-t border-line bg-surface">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Kenapa memakai sistem ini?</h2>
                    <p class="mt-3 text-ink-soft">Rekomendasi spesifikasi yang jelas, cepat, dan bisa dipertanggungjawabkan.</p>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="feature in features" :key="feature.title" class="card-surface rounded-2xl p-6 shadow-sm">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-soft text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path v-for="(d, index) in feature.icon" :key="index" :d="d" />
                            </svg>
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-ink">{{ feature.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ feature.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-3xl bg-navy px-6 py-12 text-center sm:px-12">
                <h2 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Siap menemukan laptop yang tepat?</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white/70 sm:text-base">
                    Mulai konsultasi sekarang. Tidak perlu membuat akun untuk mencoba.
                </p>
                <Link
                    :href="route('diagnostic-sessions.create')"
                    class="mt-6 inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-navy transition-colors hover:bg-[#F0F4F8]"
                >
                    Mulai Konsultasi
                </Link>
            </div>
        </section>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const highlights = [
    { label: 'Metode', value: 'Forward Chaining' },
    { label: 'Output', value: 'Spesifikasi + Katalog' },
    { label: 'Transparan', value: 'Alasan kecocokan' },
];

const heroFeatures = [
    {
        label: 'Proses Cepat',
        desc: 'Konsultasi hanya beberapa menit.',
        icon: ['M13 2 3 14h7l-1 8 10-12h-7l1-8Z'],
    },
    {
        label: 'Rekomendasi Akurat',
        desc: 'Menggunakan metode Forward Chaining.',
        icon: ['M12 3 4 6v6c0 5 3.4 8.5 8 9 4.6-.5 8-4 8-9V6l-8-3Z', 'M9 12l2 2 4-4'],
    },
    {
        label: 'Spesifikasi Lengkap',
        desc: 'Detail spesifikasi seperti CPU, RAM, storage, GPU, dan lainnya.',
        icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'],
    },
];

const features = [
    {
        title: 'Proses Cepat',
        description: 'Tiga langkah konsultasi singkat. Sistem langsung menyimpulkan kebutuhan spesifikasi Anda.',
        icon: ['M13 2 3 14h7l-1 8 10-12h-7l1-8Z'],
    },
    {
        title: 'Rekomendasi Akurat',
        description: 'Aturan inferensi mengevaluasi processor, RAM, penyimpanan, dan GPU terhadap kebutuhan nyata.',
        icon: ['M12 3 4 6v6c0 5 3.4 8.5 8 9 4.6-.5 8-4 8-9V6l-8-3Z', 'M9 12l2 2 4-4'],
    },
    {
        title: 'Spesifikasi Lengkap',
        description: 'Lihat processor, RAM, storage, graphics, layar, baterai, harga, dan alternatif laptop.',
        icon: ['M9.75 17 9 20l-1 1h8l-1-1-.75-3', 'M3 13h18', 'M5 17h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z'],
    },
];
</script>
