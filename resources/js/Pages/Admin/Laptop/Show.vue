<template>
    <AdminLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
            <PageHeader title="Detail Laptop" :subtitle="`${spec.brand} ${spec.model}`">
                <template #actions>
                    <div class="flex items-center gap-3">
                        <Link
                            :href="route('admin.laptops.index')"
                            class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            <span aria-hidden="true">←</span>
                            Kembali ke daftar
                        </Link>
                        <Link
                            :href="route('admin.laptops.edit', spec.id)"
                            class="inline-flex items-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                        >
                            Edit
                        </Link>
                    </div>
                </template>
            </PageHeader>

            <div class="overflow-hidden rounded-xl border border-line bg-surface shadow-sm">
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
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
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