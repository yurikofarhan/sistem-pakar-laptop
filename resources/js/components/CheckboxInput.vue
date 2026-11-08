<template>
    <label class="flex items-center gap-2 cursor-pointer">
        <input
            v-bind="$attrs"
            type="checkbox"
            :checked="modelValue"
            :disabled="disabled"
            class="h-4 w-4 shrink-0 rounded border-line text-blue-600 focus:ring-blue-500 dark:border-[#334e68] dark:bg-[#334e68] disabled:cursor-not-allowed disabled:opacity-50"
            @change="onChange"
        />
        <span class="text-sm text-ink dark:text-[#BCCCDC]">
            <slot>{{ label }}</slot>
        </span>
    </label>
</template>

<script setup lang="ts">
// `Event`/`InputEvent` adalah tipe DOM global (lib.dom).
withDefaults(
    defineProps<{
        /** Nilai boolean v-model. */
        modelValue: boolean;
        /** Teks label (bisa diganti lewat slot default). */
        label?: string;
        /** Nonaktifkan checkbox. */
        disabled?: boolean;
    }>(),
    {
        label: undefined,
        disabled: false,
    }
);

defineOptions({ inheritAttrs: false });

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

function onChange(event: Event): void {
    emit('update:modelValue', (event.target as HTMLInputElement).checked);
}
</script>
