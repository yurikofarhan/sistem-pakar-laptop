<template>
    <AdminLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center">
                    <inertia-link
                        :href="route('admin.laptops.index')"
                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 mr-4"
                    >
                        ← Kembali
                    </inertia-link>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Detail Laptop
                    </h1>
                </div>
                <inertia-link
                    :href="route('admin.laptops.edit', spec.id)"
                    class="inline-flex items-center px-4 py-2 bg-yellow-600 text-white font-medium rounded-lg hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 transition-colors"
                >
                    Edit
                </inertia-link>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                                {{ spec.brand }} {{ spec.model }}
                            </h2>
                            <p class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mt-2">
                                Rp{{ formatPrice(spec.price) }}
                            </p>
                        </div>
                        <span
                            :class="[
                                'px-3 py-1 inline-flex text-sm font-semibold rounded-full',
                                spec.is_active
                                    ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                    : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                            ]"
                        >
                            {{ spec.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Brand</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.brand }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Model</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.model }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Processor</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.processor }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">RAM</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.ram_gb }} GB</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Storage</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.storage_gb }} GB</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Graphics</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.graphics }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Berat</dt>
                            <dd class="text-base text-gray-900 dark:text-white">{{ spec.weight_kg }} kg</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Battery</dt>
                            <dd class="text-base text-gray-900 dark:text-white">
                                {{ spec.battery_wh ? spec.battery_wh + ' Wh' : '-' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { route } from '@/route';

interface LaptopSpec {
    id: number;
    brand: string;
    model: string;
    price: string;
    processor: string;
    ram_gb: number;
    storage_gb: number;
    graphics: string;
    battery_wh: string | null;
    weight_kg: string;
    is_active: boolean;
}

defineProps<{
    spec: LaptopSpec;
}>();

const formatPrice = (price: string | number): string => {
    const numPrice = typeof price === 'string' ? parseFloat(price) : price;
    return numPrice.toLocaleString('id-ID');
};
</script>