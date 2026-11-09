<template>
    <AdminLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
            <PageHeader title="Edit Laptop" :subtitle="`${spec.brand} ${spec.model}`">
                <template #actions>
                    <Link
                        :href="route('admin.laptops.index')"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        <span aria-hidden="true">←</span>
                        Kembali ke daftar
                    </Link>
                </template>
            </PageHeader>

            <div class="rounded-xl border border-line bg-surface p-6 shadow-sm">
                <LaptopForm
                    :initial-data="spec"
                    :is-edit="true"
                    @cancel="goBackIndex"
                />
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { route } from '@/route';
import PageHeader from '@/components/PageHeader.vue';

// Router Inertia tidak bisa dipakai langsung di handler inline template
// (quirk vue-tsc) — bungkus lewat fungsi script-setup.
const goBackIndex = () => router.visit(route('admin.laptops.index'));
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LaptopForm from '@/components/LaptopForm.vue';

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
}

defineProps<{
    spec: LaptopSpec;
}>();
</script>