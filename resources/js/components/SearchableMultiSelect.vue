<template>
    <div class="w-full">
        <!-- Chip pilihan aktif -->
        <div v-if="modelValue.length > 0" class="flex flex-wrap gap-2 mb-3">
            <span
                v-for="value in modelValue"
                :key="value"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800"
            >
                {{ labelOf(value) }}
                <button
                    type="button"
                    class="rounded-full hover:bg-indigo-100 dark:hover:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    :aria-label="`Hapus ${labelOf(value)}`"
                    @click="removeValue(value)"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </span>
        </div>

        <div>
            <input
                ref="searchInput"
                type="text"
                :value="query"
                role="combobox"
                :aria-expanded="isOpen ? 'true' : 'false'"
                :aria-controls="listboxId"
                :aria-autocomplete="'list'"
                :id="inputId"
                :placeholder="placeholder"
                aria-activedescendant="isOpen && highlightedIndex >= 0 && filteredOptions[highlightedIndex] ? `${listboxId}-opt-${filteredOptions[highlightedIndex].value}` : undefined"
                class="block w-full px-3 py-2 text-sm rounded-md border shadow-sm transition-colors placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white text-gray-900 border-gray-300 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-500 dark:focus:ring-indigo-500"
                @focus="isOpen = true"
                @input="onQueryInput"
                @keydown="onKeydown"
            />

            <!--
                Panel hasil pencarian — layout normal (bukan absolute).
                Saat terbuka, tinggi komponen bertambah dan konten di bawahnya
                terdorong ke bawah; daftar panjang di-scroll internal max-h-60.
            -->
            <ul
                v-show="isOpen"
                ref="listboxEl"
                :id="listboxId"
                role="listbox"
                :aria-label="label"
                class="mt-1 w-full max-h-60 overflow-auto rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg"
            >
                <li
                    v-for="(option, index) in filteredOptions"
                    :id="`${listboxId}-opt-${option.value}`"
                    :key="option.value"
                    role="option"
                    :aria-selected="isOpen && highlightedIndex === index ? 'true' : 'false'"
                    :class="[
                        'px-3 py-2 text-sm cursor-pointer flex items-center justify-between gap-2 focus:outline-none',
                        isOpen && highlightedIndex === index
                            ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300'
                            : 'text-gray-800 dark:text-gray-200'
                    ]"
                    @mousedown.prevent="toggleOption(option.value)"
                    @mouseenter="highlightedIndex = index"
                >
                    <span class="break-words">
                        <span class="block">{{ option.label }}</span>
                        <span v-if="option.hint" class="block text-xs text-gray-500 dark:text-gray-400">
                            {{ option.hint }}
                        </span>
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400 shrink-0">Pilih</span>
                </li>
                <li v-if="filteredOptions.length === 0" class="px-3 py-4 text-sm text-gray-500 dark:text-gray-400">
                    {{ emptyText }}
                </li>
            </ul>
        </div>
        <p v-if="error" class="mt-2 text-sm text-red-600 dark:text-red-400">
            {{ typeof error === 'string' ? error : error.join(', ') }}
        </p>
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface MultiSelectOption {
    value: string;
    label: string;
    hint?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: string[];
        options: MultiSelectOption[];
        label: string;
        /** Placeholder untuk field pencarian. Default aman bila kosong. */
        placeholder?: string;
        /** Placeholder bila hasil pencarian kosong. */
        emptyText?: string;
        /** Pesan error (wajib diisi) atau error server (string atau array pesan). */
        error?: string | string[] | undefined;
        /** Opsional, gunakan id unik bila form punya banyak instance. */
        inputId?: string;
    }>(),
    {
        placeholder: 'Cari...',
        emptyText: 'Tidak ditemukan',
        error: undefined,
        inputId: 'search-multiselect',
    }
);

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

const query = ref('');
const isOpen = ref(false);
const highlightedIndex = ref(0);
const listboxId = `listbox-${props.inputId}`;

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    const selected = new Set(props.modelValue);
    if (q === '') {
        return props.options.filter((option) => !selected.has(option.value));
    }

    return props.options.filter(
        (option) =>
            !selected.has(option.value) &&
            (option.label.toLowerCase().includes(q) || (option.hint ?? '').toLowerCase().includes(q))
    );
});

const labelOf = (value: string): string =>
    props.options.find((option) => option.value === value)?.label ?? value;

const toggleOption = (value: string) => {
    if (props.modelValue.includes(value)) {
        emit('update:modelValue', props.modelValue.filter((v) => v !== value));
        return;
    }
    emit('update:modelValue', [...props.modelValue, value]);
    query.value = '';
    searchInput.value?.focus();
};

const removeValue = (value: string) => {
    emit('update:modelValue', props.modelValue.filter((v) => v !== value));
};

const onQueryInput = (event: Event) => {
    query.value = (event.target as HTMLInputElement).value;
    isOpen.value = true;
    highlightedIndex.value = 0;
};

const onKeydown = (event: KeyboardEvent) => {
    // Tombol saat dropdown terbuka.
    if (!isOpen.value) return;

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            highlightedIndex.value = Math.min(highlightedIndex.value + 1, filteredOptions.value.length - 1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            highlightedIndex.value = Math.max(highlightedIndex.value - 1, 0);
            break;
        case 'Enter':
            event.preventDefault();
            if (filteredOptions.value.length > 0) {
                toggleOption(filteredOptions.value[highlightedIndex.value].value);
            }
            break;
        case 'Escape':
            event.preventDefault();
            isOpen.value = false;
            break;
    }
};

const onClickOutside = (event: MouseEvent) => {
    const target = event.target as Node;
    const isInside =
        (searchInput.value && searchInput.value.contains(target)) ||
        (listboxEl.value && listboxEl.value.contains(target));
    if (!isInside) {
        isOpen.value = false;
    }
};

const searchInput = ref<HTMLInputElement | null>(null);
const listboxEl = ref<HTMLElement | null>(null);

// Jaga agar baris terpilih tetap valid saat daftar hasil menyusut.
watch(filteredOptions, () => {
    if (filteredOptions.value.length === 0) {
        highlightedIndex.value = 0;
    } else if (filteredOptions.value.length - 1 < highlightedIndex.value) {
        highlightedIndex.value = Math.max(0, filteredOptions.value.length - 1);
    }
});

onMounted(() => {
    document.addEventListener('mousedown', onClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onClickOutside);
});
</script>
