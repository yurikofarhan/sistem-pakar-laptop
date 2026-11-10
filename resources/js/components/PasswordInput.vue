<template>
    <div class="relative">
        <TextInput
            v-bind="$attrs"
            :type="isVisible ? 'text' : 'password'"
            class="pr-12"
        />
        <button
            type="button"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-soft hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
            :aria-label="isVisible ? 'Sembunyikan password' : 'Tampilkan password'"
            :aria-pressed="isVisible"
            @click="isVisible = !isVisible"
        >
            <svg v-if="isVisible" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3l18 18" />
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                <path d="M9.9 5.2A11.5 11.5 0 0 1 12 5c5 0 8.5 4.5 9.5 7-.4 1-1.2 2.2-2.4 3.3" />
                <path d="M6.2 6.2C3.9 7.5 2.6 9.5 2.5 12c.5 1.5 1.5 3 3 4.2A10.4 10.4 0 0 0 12 19c1.2 0 2.3-.2 3.3-.6" />
            </svg>
            <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2.5 12C3.5 9.5 7 5 12 5s8.5 4.5 9.5 7c-1 2.5-4.5 7-9.5 7s-8.5-4.5-9.5-7Z" />
                <circle cx="12" cy="12" r="2.5" />
            </svg>
        </button>
    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import TextInput from '@/components/TextInput.vue';

const isVisible = ref(false);
</script>
