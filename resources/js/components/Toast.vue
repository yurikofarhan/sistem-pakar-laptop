<template>
    <div
        class="fixed bottom-4 left-4 right-4 sm:left-auto sm:right-4 sm:w-96 max-w-full z-[60] flex flex-col gap-2 items-end pointer-events-none"
    >
        <TransitionGroup
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-2"
        >
            <!-- Toast terbaru di atas; antar item berjarak gap-2.
                 Latar solid (putih / gray-800) agar teks kontras; aksen warna
                 hanya di border + ikon status. -->
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :role="toast.type === 'error' ? 'alert' : 'status'"
                class="pointer-events-auto w-full flex items-start gap-3 rounded-lg border px-4 py-3 shadow-md text-sm font-medium bg-white dark:bg-gray-800"
                :class="toast.type === 'error'
                    ? 'border-red-500 dark:border-red-400 text-gray-800 dark:text-gray-100'
                    : 'border-green-500 dark:border-green-400 text-gray-800 dark:text-gray-100'"
            >
                <!-- Ikon status -->
                <svg v-if="toast.type === 'error'" class="h-5 w-5 shrink-0 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <svg v-else class="h-5 w-5 shrink-0 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>

                <p class="flex-1">{{ toast.message }}</p>

                <button
                    type="button"
                    class="pointer-events-auto shrink-0 rounded-md p-0.5 hover:bg-black/5 dark:hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-current"
                    aria-label="Tutup notifikasi"
                    @click="close(toast.id)"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

interface ToastItem {
    id: number;
    type: 'success' | 'error';
    message: string;
}

const page = usePage();
const toasts = ref<ToastItem[]>([]);
const timers = new Map<number, ReturnType<typeof setTimeout>>();

const DISPLAY_MS = 6000;
// Batasi jumlah toast tampil sekaligus; yang terlama dibuang lebih dulu.
const MAX_VISIBLE = 3;

let nextId = 0;

function remove(id: number): void {
    const timer = timers.get(id);
    if (timer !== undefined) {
        clearTimeout(timer);
        timers.delete(id);
    }
    toasts.value = toasts.value.filter((item) => item.id !== id);
}

function show(next: Omit<ToastItem, 'id'>): void {
    nextId += 1;
    const id = nextId;

    toasts.value = [{ ...next, id }, ...toasts.value];

    if (toasts.value.length > MAX_VISIBLE) {
        const overflow = toasts.value.slice(MAX_VISIBLE);
        for (const item of overflow) {
            remove(item.id);
        }
    }

    timers.set(
        id,
        setTimeout(() => {
            remove(id);
        }, DISPLAY_MS)
    );
}

function close(id: number): void {
    remove(id);
}

// Flash session Laravel dibagikan HandleInertiaRequests (flash.success/error).
// Hanya bereaksi saat ada pesan baru; navigasi tanpa flash tidak menampilkan
// ulang notifikasi lama (flash hanya sekali per tindakan).
watch(
    () => [page.props.flash?.error, page.props.flash?.success] as const,
    ([error, success]) => {
        if (error) {
            show({ type: 'error', message: error });
        } else if (success) {
            show({ type: 'success', message: success });
        }
    },
    { immediate: true }
);
</script>
