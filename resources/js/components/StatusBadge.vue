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
    info: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200',
    neutral: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
};

const badgeClass = computed(() => `${baseClass} ${variantClasses[props.variant]}`);
</script>
