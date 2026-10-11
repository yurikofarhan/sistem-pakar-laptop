<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Brand -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Brand <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.brand"
                    type="text"
                    required
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.brand" class="mt-1 text-sm text-red-600">{{ errors.brand }}</p>
            </div>

            <!-- Model -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Model <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.model"
                    type="text"
                    required
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.model" class="mt-1 text-sm text-red-600">{{ errors.model }}</p>
            </div>

            <!-- Price -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Harga (Rp) <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.price"
                    type="number"
                    required
                    min="0"
                    step="100000"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.price" class="mt-1 text-sm text-red-600">{{ errors.price }}</p>
            </div>

            <!-- Processor -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Processor <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.processor"
                    type="text"
                    required
                    placeholder="Contoh: Intel Core i5"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.processor" class="mt-1 text-sm text-red-600">{{ errors.processor }}</p>
            </div>

            <!-- RAM -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    RAM (GB) <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.ram_gb"
                    type="number"
                    required
                    min="0"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.ram_gb" class="mt-1 text-sm text-red-600">{{ errors.ram_gb }}</p>
            </div>

            <!-- Storage -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Storage (GB) <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.storage_gb"
                    type="number"
                    required
                    min="0"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.storage_gb" class="mt-1 text-sm text-red-600">{{ errors.storage_gb }}</p>
            </div>

            <!-- Graphics -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Graphics <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.graphics"
                    type="text"
                    required
                    placeholder="Contoh: NVIDIA GeForce RTX 3060"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.graphics" class="mt-1 text-sm text-red-600">{{ errors.graphics }}</p>
            </div>

            <!-- Weight -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Berat (kg) <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.weight_kg"
                    type="number"
                    required
                    min="0"
                    step="0.1"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.weight_kg" class="mt-1 text-sm text-red-600">{{ errors.weight_kg }}</p>
            </div>

            <!-- Battery -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Battery (Wh)
                </label>
                <input
                    v-model="form.battery_wh"
                    type="number"
                    min="0"
                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                />
                <p v-if="errors.battery_wh" class="mt-1 text-sm text-red-600">{{ errors.battery_wh }}</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
            <slot name="actions">
                <button
                    type="button"
                    @click="$emit('cancel')"
                    class="px-4 py-2 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors disabled:opacity-50"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </slot>
        </div>
    </form>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { route } from '@/route';

interface Props {
    initialData?: {
        id?: number;
        brand: string;
        model: string;
        price: string;
        processor: string;
        ram_gb: number;
        storage_gb: number;
        graphics: string;
        battery_wh: string | null;
        weight_kg: string;
    };
    isEdit?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    initialData: () => ({
        brand: '',
        model: '',
        price: '',
        processor: '',
        ram_gb: 8,
        storage_gb: 256,
        graphics: '',
        battery_wh: null,
        weight_kg: '1.5',
    }),
    isEdit: false,
});

const form = useForm({
    brand: props.initialData.brand,
    model: props.initialData.model,
    price: props.initialData.price,
    processor: props.initialData.processor,
    ram_gb: props.initialData.ram_gb,
    storage_gb: props.initialData.storage_gb,
    graphics: props.initialData.graphics,
    battery_wh: props.initialData.battery_wh,
    weight_kg: props.initialData.weight_kg,
});

const errors = form.errors;

const submit = () => {
    if (props.isEdit && props.initialData.id) {
        form.put(route('admin.laptops.update', props.initialData.id));
    } else {
        form.post(route('admin.laptops.store'));
    }
};
</script>