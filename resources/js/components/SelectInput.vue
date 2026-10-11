<template>
    <select
        :value="modelValue ?? ''"
        :aria-invalid="error ? 'true' : undefined"
        :class="inputClass"
        @change="onChange"
    >
        <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
        <option
            v-for="option in options"
            :key="String(option.value)"
            :value="option.value"
        >
            {{ option.label }}
        </option>
        <slot />
    </select>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface SelectOption {
    value: string | number | boolean;
    label: string;
}

const props = withDefaults(
    defineProps<{
        /**
         * Nilai v-model. Union cukup lebar agar menampung field string,
         * number, maupun boolean (mis. is_active) dari useForm.
         */
        modelValue?: string | number | boolean | null;
        /** Opsi daftar; alternatif lain pakai slot default (<option> manual). */
        options?: SelectOption[];
        /** Opsi placeholder nonaktif di awal daftar (opsional). */
        placeholder?: string | undefined;
        /** Pesan error; bila terisi, border select merah. */
        error?: string | undefined;
    }>(),
    {
        modelValue: '',
        options: () => [],
        placeholder: undefined,
        error: undefined,
    }
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number | boolean];
}>();

const baseClass =
    'block w-full px-3 py-2 text-sm rounded-md border shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white text-gray-900 border-gray-300 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:focus:ring-indigo-500';

const errorClass = 'border-red-500 focus:ring-red-500 focus:border-red-500 dark:border-red-500';

const inputClass = computed(() => `${baseClass} ${props.error ? errorClass : ''}`);

function onChange(event: Event): void {
    const select = event.target as HTMLSelectElement;

    // Kembalikan tipe asli bila ada opsi non-string (boolean/number).
    const matched = props.options.find((option) => String(option.value) === select.value);
    const value = matched ? matched.value : select.value;

    emit('update:modelValue', value);
}
</script>
