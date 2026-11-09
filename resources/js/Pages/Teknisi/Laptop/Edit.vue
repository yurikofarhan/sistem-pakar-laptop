<template>
    <AdminLayout>
        <PageHeader title="Edit Spesifikasi" :subtitle="`${spec.brand} ${spec.model}`">
            <template #actions>
                <Button :href="route('teknisi.laptops.index')" variant="secondary">← Kembali ke daftar</Button>
            </template>
        </PageHeader>

        <Card>
            <LaptopForm
                :initial-data="spec"
                is-edit
                :update-route="route('teknisi.laptops.update', spec.id)"
                @cancel="router.visit(route('teknisi.laptops.index'))"
            />
        </Card>
    </AdminLayout>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import LaptopForm from '@/components/LaptopForm.vue';
import PageHeader from '@/components/PageHeader.vue';

defineProps<{
    spec: {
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
    };
}>();
</script>
