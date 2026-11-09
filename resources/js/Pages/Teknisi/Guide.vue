<template>
    <AdminLayout>
        <PageHeader title="Panduan Teknisi" subtitle="Panduan singkat pengajuan dan perbaikan spesifikasi laptop." />

        <div class="grid gap-4 lg:grid-cols-2">
            <Card v-for="(step, index) in steps" :key="step.title">
                <div class="flex items-start gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-sm font-bold text-primary">
                        {{ index + 1 }}
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-ink">{{ step.title }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ step.description }}</p>
                    </div>
                </div>
            </Card>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';

const steps = [
    {
        title: 'Ajukan spesifikasi',
        description: 'Buka menu Spesifikasi Laptop, tambah data, lalu isi spesifikasi berdasarkan sumber tepercaya. Pengajuan baru menunggu pemeriksaan admin.',
    },
    {
        title: 'Pantau status pengajuan',
        description: 'Buka Pengajuan Verifikasi atau Riwayat Pengajuan untuk melihat status dan catatan admin. Data yang masih menunggu atau ditolak belum digunakan dalam rekomendasi.',
    },
    {
        title: 'Perbaiki pengajuan ditolak',
        description: 'Baca catatan admin, pilih Perbaiki & Ajukan Ulang, koreksi data, lalu kirim ulang. Hanya admin yang dapat menyetujui atau menolak pengajuan.',
    },
    {
        title: 'Pastikan data akurat',
        description: 'Periksa merek, model, harga, processor, RAM, penyimpanan, graphics, berat, dan baterai sebelum mengajukan. Data baru digunakan sistem setelah disetujui admin.',
    },
];
</script>
