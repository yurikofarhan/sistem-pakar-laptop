<template>
    <AppLayout>
        <!-- Hero -->
        <section class="relative overflow-hidden bg-white dark:bg-[#102a43]">
            <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-primary/10 blur-3xl motion-blob"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-primary/5 blur-3xl motion-blob motion-blob--slow"></div>

            <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-8 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-10">
                <div class="motion-rise">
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
                            class="group inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:bg-primary-hover hover:shadow-md active:scale-[0.98]"
                        >
                            Mulai Konsultasi
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </Link>
                        <Link
                            :href="user ? route('diagnostic-sessions.index') : route('login')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-surface px-6 py-3 text-sm font-semibold text-ink transition-all duration-200 hover:bg-canvas active:scale-[0.98] dark:border-white/20 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                        >
                            Lihat Riwayat
                        </Link>
                    </div>

                    <!-- 3 feature cards kecil horizontal -->
                    <div class="mt-7 grid max-w-xl grid-cols-3 gap-3 sm:mt-8">
                        <div v-for="feature in heroFeatures" :key="feature.label" class="group rounded-xl border border-line bg-surface/80 p-3 transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-md dark:border-white/10 dark:bg-white/5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary transition-transform duration-200 group-hover:scale-105 dark:bg-primary/20">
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
                <div
                    ref="heroStage"
                    class="relative flex items-center justify-center"
                    @mousemove="onHeroMove"
                    @mouseleave="resetHeroTilt"
                >
                    <!-- Glow dekoratif -->
                    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                        <div class="motion-blob absolute -right-4 top-0 h-56 w-56 rounded-full bg-primary/15 blur-3xl"></div>
                        <div class="motion-blob motion-blob--slow absolute -left-6 bottom-2 h-48 w-48 rounded-full bg-primary/10 blur-3xl"></div>
                    </div>

                    <div class="motion-rise relative w-full max-w-[36rem]">
                        <img
                            src="/images/hero-img.png"
                            alt="Ilustrasi laptop dengan jaringan data, server, dan grafik analisis spesifikasi"
                            class="h-auto w-full select-none transition-transform duration-300 ease-out will-change-transform"
                            :style="heroTiltStyle"
                            width="780"
                            height="646"
                            draggable="false"
                        />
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
                    <article v-for="feature in features" :key="feature.title" class="card-surface rounded-2xl p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg hover:border-primary/20">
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
                    class="mt-6 inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-navy transition-all duration-200 hover:bg-[#F0F4F8] hover:shadow-md active:scale-[0.98]"
                >
                    Mulai Konsultasi
                </Link>
            </div>
        </section>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

/** Efek parallax ringan pada ilustrasi hero. */
const heroStage = ref<HTMLElement | null>(null);
const heroTilt = ref({ x: 0, y: 0 });
const prefersReducedMotion = ref(false);

const heroTiltStyle = computed(() => ({
    transform: `perspective(1200px) rotateX(${heroTilt.value.x}deg) rotateY(${heroTilt.value.y}deg)`,
}));

const onHeroMove = (event: MouseEvent) => {
    if (prefersReducedMotion.value || !heroStage.value) {
        return;
    }

    const rect = heroStage.value.getBoundingClientRect();
    const relativeX = (event.clientX - rect.left) / rect.width - 0.5;
    const relativeY = (event.clientY - rect.top) / rect.height - 0.5;

    heroTilt.value = {
        x: Number((-relativeY * 4).toFixed(2)),
        y: Number((relativeX * 6).toFixed(2)),
    };
};

const resetHeroTilt = () => {
    heroTilt.value = { x: 0, y: 0 };
};

onMounted(() => {
    prefersReducedMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
});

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

<style scoped>
@keyframes hero-rise {
    from {
        opacity: 0;
        transform: translateY(18px) scale(0.985);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes blob-drift {
    0%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
    }
    50% {
        transform: translate3d(14px, -18px, 0) scale(1.08);
    }
}

.motion-rise {
    animation: hero-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.motion-blob {
    animation: blob-drift 16s ease-in-out infinite;
}

.motion-blob--slow {
    animation-duration: 22s;
    animation-direction: reverse;
}

@media (prefers-reduced-motion: reduce) {
    .motion-rise,
    .motion-blob {
        animation: none;
    }
}
</style>
