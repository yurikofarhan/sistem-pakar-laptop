<template>
    <Link
        v-if="href"
        :href="href"
        :class="classes"
        :aria-disabled="disabled || loading ? 'true' : undefined"
        v-bind="$attrs"
        @click="onLinkClick"
    >
        <LoadingSpinner v-if="loading" class="shrink-0" />
        <slot />
    </Link>
    <button
        v-else
        :type="type"
        :class="classes"
        :disabled="disabled || loading"
        v-bind="$attrs"
        @click="emit('click', $event)"
    >
        <LoadingSpinner v-if="loading" class="shrink-0" />
        <slot />
    </button>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import LoadingSpinner from '@/components/LoadingSpinner.vue';

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';

const props = withDefaults(
    defineProps<{
        /** Gaya tombol. */
        variant?: ButtonVariant;
        /** Tipe native button (diabaikan bila `href` diisi). */
        type?: 'button' | 'submit' | 'reset';
        /** Status nonaktif. */
        disabled?: boolean;
        /** Tampilkan spinner dan nonaktifkan tombol. */
        loading?: boolean;
        /** Bila diisi, render sebagai link Inertia (navigasi) bukan <button>. */
        href?: string;
    }>(),
    {
        variant: 'primary',
        type: 'button',
        disabled: false,
        loading: false,
        href: undefined,
    }
);

// Template punya dua root potensial (link vs button), jadi fallthrough
// attrs diikat manual ke kedua cabang.
defineOptions({ inheritAttrs: false });

const emit = defineEmits<{
    click: [event: MouseEvent];
}>();

const baseClass =
    'inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-colors border border-transparent focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 disabled:opacity-50 disabled:cursor-not-allowed';

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'bg-indigo-600 text-white hover:bg-indigo-700 dark:bg-indigo-600 dark:hover:bg-indigo-500',
    secondary:
        'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700',
    danger: 'bg-red-600 text-white hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-500',
    ghost: 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white',
};

const classes = computed(() => {
    const inert =
        props.href && (props.disabled || props.loading) ? 'opacity-50 cursor-not-allowed pointer-events-none' : '';

    return `${baseClass} ${variantClasses[props.variant]} ${inert}`;
});

function onLinkClick(event: MouseEvent): void {
    if (props.disabled || props.loading) {
        event.preventDefault();
        return;
    }

    emit('click', event);
}
</script>
