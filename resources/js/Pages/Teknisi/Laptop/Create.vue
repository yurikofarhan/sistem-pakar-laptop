<template>
    <AdminLayout>
        <PageHeader title="Tambah Spesifikasi" subtitle="Spesifikasi baru akan diajukan untuk diverifikasi teknisi lain.">
            <template #actions>
                <Button :href="route('teknisi.laptops.index')" variant="secondary">← Kembali ke daftar</Button>
            </template>
        </PageHeader>

        <Card>
            <LaptopForm
                :store-route="route('teknisi.laptops.store')"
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
</script>
