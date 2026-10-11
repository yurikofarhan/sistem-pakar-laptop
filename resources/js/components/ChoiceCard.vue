<template>
    <label class="relative block">
        <input
            type="radio"
            class="sr-only peer"
            :name="name"
            :value="value"
            :checked="modelValue === value"
            @change="emit('update:modelValue', value)"
        />
        <div
            class="p-4 rounded-lg border cursor-pointer transition-colors
                border-gray-200 dark:border-gray-700
                hover:border-gray-300 dark:hover:border-gray-600
                peer-checked:border-indigo-600 peer-checked:bg-indigo-50
                dark:peer-checked:border-indigo-400 dark:peer-checked:bg-indigo-900/20
                peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2
                dark:peer-focus-visible:ring-offset-gray-900"
        >
            <div class="flex items-start gap-3">
                <!-- Ikon radio visual mengikuti state native; input tetap
                     fokus & terkontrol keyboard walau sr-only. -->
                <span
                    class="mt-0.5 shrink-0 flex items-center justify-center w-4 h-4 rounded-full border-2 transition-colors"
                    :class="modelValue === value
                        ? 'border-indigo-600 dark:border-indigo-400'
                        : 'border-gray-300 dark:border-gray-600'"
                    aria-hidden="true"
                >
                    <span
                        v-if="modelValue === value"
                        class="w-2 h-2 rounded-full bg-indigo-600 dark:bg-indigo-400"
                    ></span>
                </span>
                <span>
                    <span class="block text-sm font-medium text-gray-900 dark:text-white">
                        {{ label }}
                    </span>
                    <span v-if="hint" class="block mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                        {{ hint }}
                    </span>
                </span>
            </div>
        </div>
    </label>
</template>

<script setup lang="ts">
/**
 * Kartu pilihan radio. Input native `sr-only` tetap fokus dan dapat
 * dipilih via keyboard (panah/spasi); styling kartu mengikuti state
 * `:checked` lewat kelas `peer-*` Tailwind pada elemen bersaudara
 * langsung — tanpa JS tambahan.
 */
defineProps<{
    /** Nama grup radio (native name). */
    name: string;
    /** Nilai yang dikirim bila kartu dipilih. */
    value: string;
    /** Teks pilihan. */
    label: string;
    /** Penjelasan singkat di bawah teks pilihan (opsional). */
    hint?: string | undefined;
    /** Nilai v-model grup. */
    modelValue: string | null;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();
</script>
