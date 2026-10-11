<template>
    <div>
        <label
            v-if="label"
            :for="inputId"
            class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
        >
            {{ label }}
            <span v-if="required" class="text-red-500" aria-hidden="true">*</span>
        </label>

        <slot />

        <p v-if="helper && !error" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            {{ helper }}
        </p>
        <p v-if="error" class="mt-1 text-sm text-red-600 dark:text-red-400" role="alert">
            {{ error }}
        </p>
    </div>
</template>

<script setup lang="ts">
withDefaults(
    defineProps<{
        /** Tabel field. Kosongkan bila label ditangani di luar. */
        label?: string;
        /** Teks bantuan kecil di bawah input (disembunyikan saat ada error). */
        helper?: string;
        /** Pesan validasi; bila terisi, input diberi penanda error. */
        error?: string | undefined;
        /** Tandai field wajib (bintang merah). */
        required?: boolean;
        /** `for` label -> `id` input yang sesuai (opsional, untuk aksesibilitas). */
        inputId?: string;
    }>(),
    {
        label: undefined,
        helper: undefined,
        error: undefined,
        required: false,
        inputId: undefined,
    }
);
</script>
