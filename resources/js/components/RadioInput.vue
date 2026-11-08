<template>
    <label class="flex items-start gap-2 cursor-pointer group">
        <input
            v-bind="$attrs"
            type="radio"
            :value="value"
            :checked="modelValue === value"
            :disabled="disabled"
            class="mt-0.5 h-4 w-4 shrink-0 border-line text-blue-600 focus:ring-blue-500 dark:border-[#334e68] dark:bg-[#334e68] disabled:cursor-not-allowed disabled:opacity-50"
            @change="onChange"
        />
        <span class="text-sm text-ink dark:text-[#BCCCDC]">
            {{ label }}
            <span v-if="description" class="block text-xs text-ink-soft mt-0.5">
                {{ description }}
            </span>
        </span>
    </label>
</template>

<script setup lang="ts">
// `Event` adalah tipe DOM global (lib.dom).
const props = defineProps<{
    /** Teks label pilihan. */
    label: string;
    /** Nilai pilihan ini. */
    value: string;
    /** Nilai grup (v-model bersama untuk semua radio dengan `name` sama). */
    modelValue: string;
    /** Teks bantuan kecil di bawah label (opsional). */
    description?: string | undefined;
    /** Nonaktifkan pilihan ini. */
    disabled?: boolean;
}>();

defineOptions({ inheritAttrs: false });

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

function onChange(_event: Event): void {
    emit('update:modelValue', props.value);
}
</script>
