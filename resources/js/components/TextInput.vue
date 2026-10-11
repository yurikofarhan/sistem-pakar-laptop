<template>
    <input
        :value="modelValue ?? ''"
        :aria-invalid="error ? 'true' : undefined"
        :class="inputClass"
        @input="onInput"
    />
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        /**
         * Nilai v-model. Semua field form sebaiknya bertipe string
         * (input number pun) agar sinkron dengan `useForm`.
         */
        modelValue?: string | number | null;
        /** Pesan error; bila terisi, border input merah. */
        error?: string | undefined;
    }>(),
    {
        modelValue: '',
        error: undefined,
    }
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

// Atribut native lain (type, id, placeholder, required, disabled, min, step,
// autocomplete, dll) diwariskan otomatis ke <input> lewat fallthrough attrs.
const baseClass =
    'block w-full px-3 py-2 text-sm rounded-md border shadow-sm transition-colors placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white text-gray-900 border-gray-300 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-500 dark:focus:ring-indigo-500';

const errorClass = 'border-red-500 focus:ring-red-500 focus:border-red-500 dark:border-red-500';

const inputClass = computed(() => `${baseClass} ${props.error ? errorClass : ''}`);

function onInput(event: InputEvent): void {
    emit('update:modelValue', (event.target as HTMLInputElement).value);
}
</script>
