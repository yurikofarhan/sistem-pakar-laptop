<template>
    <div class="mb-6 rounded-2xl border border-line bg-surface px-5 py-4 shadow-sm sm:px-6 sm:py-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                    {{ title }}
                </h1>
                <p v-if="subtitle || $slots.subtitle" class="mt-1.5 text-sm text-ink-soft sm:text-base">
                    <slot name="subtitle">{{ subtitle }}</slot>
                </p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-3">
                <slot name="actions" />
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
withDefaults(
    defineProps<{
        /** Judul halaman. */
        title: string;
        /** Teks pendukung di bawah judul (opsional; bisa diganti slot subtitle). */
        subtitle?: string | number | undefined;
    }>(),
    {
        subtitle: undefined,
    }
);
</script>
