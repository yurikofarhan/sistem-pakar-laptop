<template>
    <span :class="badgeClass">
        <slot />
    </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type BadgeVariant = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

const props = withDefaults(
    defineProps<{
        /** Makna badge; menentukan warna latar/teks. */
        variant?: BadgeVariant;
    }>(),
    {
        variant: 'neutral',
    }
);

const baseClass = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold';

const variantClasses: Record<BadgeVariant, string> = {
    success: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200',
    danger: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    info: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    neutral: 'bg-canvas text-gray-800 dark:bg-[#334e68] dark:text-[#BCCCDC]',
};

const badgeClass = computed(() => `${baseClass} ${variantClasses[props.variant]}`);
</script>
