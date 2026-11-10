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
    'inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl transition-colors border border-transparent focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 dark:focus:ring-offset-canvas disabled:opacity-50 disabled:cursor-not-allowed';

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'bg-primary text-white hover:bg-primary-hover shadow-sm',
    secondary:
        'bg-surface text-ink border-line hover:bg-canvas dark:hover:bg-[#334e68]',
    danger: 'bg-red-600 text-white hover:bg-red-700',
    ghost: 'text-ink-soft hover:bg-canvas hover:text-ink dark:hover:bg-[#334e68]',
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
