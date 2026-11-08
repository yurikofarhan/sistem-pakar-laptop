<template>
    <AdminLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center">
                    <inertia-link
                        :href="route('admin.laptops.index')"
                        class="text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 mr-4"
                    >
                        ← Kembali
                    </inertia-link>
                    <h1 class="text-3xl font-bold text-ink">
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

            <div class="bg-surface rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-line">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold text-ink">
                                {{ spec.brand }} {{ spec.model }}
                            </h2>
                            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400 mt-2">
                                {{ formatRupiah(spec.price) }}
                            </p>
                        </div>
                        <span
                            :class="[
                                'px-3 py-1 inline-flex text-sm font-semibold rounded-full',
                                spec.is_active
                                    ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                    : 'bg-canvas text-gray-800 dark:bg-[#334e68] dark:text-[#BCCCDC]'
                            ]"
                        >
                            {{ spec.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Brand</dt>
                            <dd class="text-base text-ink">{{ spec.brand }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Model</dt>
                            <dd class="text-base text-ink">{{ spec.model }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Processor</dt>
                            <dd class="text-base text-ink">{{ spec.processor }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">RAM</dt>
                            <dd class="text-base text-ink">{{ spec.ram_gb }} GB</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Storage</dt>
                            <dd class="text-base text-ink">{{ spec.storage_gb }} GB</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Graphics</dt>
                            <dd class="text-base text-ink">{{ spec.graphics }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Berat</dt>
                            <dd class="text-base text-ink">{{ spec.weight_kg }} kg</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-ink-soft mb-1">Battery</dt>
                            <dd class="text-base text-ink">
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
import { formatRupiah } from '@/utils/format';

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
</script>