<template>
    <div :class="cardClass">
        <slot />
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        /** Beri false untuk kontainer tanpa padding (mis. pembungkus tabel). */
        padded?: boolean;
    }>(),
    {
        padded: true,
    }
);

const cardClass = computed(() =>
    ['card-surface rounded-2xl shadow-sm overflow-hidden', props.padded ? 'p-6' : ''].join(' ').trim()
);
</script>
