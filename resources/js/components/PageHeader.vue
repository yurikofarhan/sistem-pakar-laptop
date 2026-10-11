<template>
    <div class="flex items-start justify-between gap-4 mb-8">
        <div class="min-w-0">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white break-words">
                {{ title }}
            </h1>
            <p v-if="subtitle || $slots.subtitle" class="text-gray-600 dark:text-gray-400 mt-1">
                <slot name="subtitle">{{ subtitle }}</slot>
            </p>
        </div>
        <div v-if="$slots.actions" class="flex items-center gap-3 shrink-0">
            <slot name="actions" />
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
