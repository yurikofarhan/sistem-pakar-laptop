<template>
    <div class="flex items-center -space-x-px">
        <a
            v-for="(link, index) in links"
            :key="index"
            :href="link.url || '#'"
            @click.prevent="link.url ? emit('click', link) : null"
            class="flex items-center justify-center px-3 h-8 text-sm font-medium leading-tight text-gray-500 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:z-10 focus:ring-2 focus:ring-blue-700 focus:text-blue-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white"
            :class="{ 'bg-blue-50 text-blue-600 dark:bg-gray-700 dark:text-white': link.active }"
            :aria-current="link.active ? 'page' : undefined"
        >
            <svg v-if="link.label.includes('Sebelumnya')" class="w-3 h-3 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/>
            </svg>
            <span v-html="link.label"></span>
            <svg v-if="link.label.includes('Selanjutnya')" class="w-3 h-3 ml-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
            </svg>
        </a>
    </div>
</template>

<script setup lang="ts">
interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const emit = defineEmits<{
    (e: 'click', link: PaginationLink): void;
}>();

defineProps<{
    links: PaginationLink[];
}>();
</script>
