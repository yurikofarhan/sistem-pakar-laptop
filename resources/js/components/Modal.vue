<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 overflow-hidden"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
    >
        <div class="absolute inset-0 bg-black/50" @click="close"></div>
        <div class="flex items-center justify-center min-h-screen p-4">
            <div
                :class="['relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full p-6', widthClass]"
            >
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                    {{ title }}
                </h3>

                <slot />

                <div v-if="$slots.footer" class="flex justify-end gap-3 mt-6">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from 'vue';

type ModalWidth = 'sm' | 'md' | 'lg' | 'xl';

const props = withDefaults(
    defineProps<{
        /** Tampilkan/sembunyikan modal. */
        show: boolean;
        /** Judul modal. */
        title: string;
        /** Lebar panel. */
        maxWidth?: ModalWidth;
    }>(),
    {
        maxWidth: 'md',
    }
);

const emit = defineEmits<{
    close: [];
}>();

const widthClasses: Record<ModalWidth, string> = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
};

const widthClass = computed(() => widthClasses[props.maxWidth]);

function close(): void {
    emit('close');
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        close();
    }
}

// Kunci scroll body selama modal terbuka + pasang/lepas listener Escape.
watch(
    () => props.show,
    (visible) => {
        document.body.style.overflow = visible ? 'hidden' : '';

        if (visible) {
            window.addEventListener('keydown', onKeydown);
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    },
    { immediate: true }
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
</script>
