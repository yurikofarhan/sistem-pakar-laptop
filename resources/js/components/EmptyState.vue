<template>
    <div class="text-center py-12">
        <slot name="icon">
            <div class="w-16 h-16 bg-canvas dark:bg-[#334e68] rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                    />
                </svg>
            </div>
        </slot>

        <h3 class="text-lg font-semibold text-ink mb-2">
            {{ title }}
        </h3>
        <p v-if="description" class="text-ink-soft mb-6 max-w-md mx-auto break-words">
            {{ description }}
        </p>
        <div v-else class="mb-6"></div>

        <slot name="action" />
    </div>
</template>

<script setup lang="ts">
withDefaults(
    defineProps<{
        /** Judul empty state. */
        title: string;
        /** Penjelasan singkat di bawah judul (opsional). */
        description?: string | undefined;
    }>(),
    {
        description: undefined,
    }
);
</script>
