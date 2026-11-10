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
            class="flex min-h-20 h-full p-4 rounded-xl border cursor-pointer transition-colors
                border-line bg-surface
                hover:border-primary/60
                peer-checked:border-primary peer-checked:bg-primary-soft
                peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-2
                dark:peer-focus-visible:ring-offset-canvas"
        >
            <div class="flex items-start gap-3">
                <!-- Ikon radio visual mengikuti state native; input tetap
                     fokus & terkontrol keyboard walau sr-only. -->
                <span
                    class="mt-0.5 shrink-0 flex items-center justify-center w-4 h-4 rounded-full border-2 transition-colors"
                    :class="modelValue === value
                        ? 'border-primary'
                        : 'border-line'"
                    aria-hidden="true"
                >
                    <span
                        v-if="modelValue === value"
                        class="w-2 h-2 rounded-full bg-primary"
                    ></span>
                </span>
                <span>
                    <span class="block text-sm font-medium text-ink">
                        {{ label }}
                    </span>
                    <span v-if="hint" class="block mt-0.5 text-sm text-ink-soft">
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
