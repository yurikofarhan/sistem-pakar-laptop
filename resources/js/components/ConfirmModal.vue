<template>
    <Modal
        :show="show"
        :title="title"
        :max-width="maxWidth"
        @close="emit('cancel')"
    >
        <div class="text-sm text-gray-600 dark:text-gray-400">
            <slot />
        </div>

        <template #footer>
            <Button variant="secondary" type="button" @click="emit('cancel')">
                {{ cancelLabel }}
            </Button>
            <Button
                :variant="variant"
                type="button"
                :loading="loading"
                @click="emit('confirm')"
            >
                {{ confirmLabel }}
            </Button>
        </template>
    </Modal>
</template>

<script setup lang="ts">
import Modal from '@/components/Modal.vue';
import Button from '@/components/Button.vue';

withDefaults(
    defineProps<{
        /** Tampilkan/sembunyikan modal. */
        show: boolean;
        /** Judul modal. */
        title: string;
        /** Label tombol konfirmasi. */
        confirmLabel?: string;
        /** Label tombol batal. */
        cancelLabel?: string;
        /** Gaya tombol konfirmasi. */
        variant?: 'primary' | 'danger';
        /** Status loading tombol konfirmasi. */
        loading?: boolean;
        /** Lebar panel. */
        maxWidth?: 'sm' | 'md' | 'lg' | 'xl';
    }>(),
    {
        confirmLabel: 'Konfirmasi',
        cancelLabel: 'Batal',
        variant: 'danger',
        loading: false,
        maxWidth: 'md',
    }
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();
</script>
