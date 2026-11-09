<template>
    <AdminLayout>
        <PageHeader title="Panduan Pengelolaan Laptop" subtitle="Langkah mengelola spesifikasi laptop dan menjaga kualitas data katalog." />

        <div class="grid gap-4 lg:grid-cols-2">
            <Card v-for="(section, index) in sections" :key="section.title">
                <div class="flex items-start gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-sm font-bold text-primary">
                        {{ index + 1 }}
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-ink">{{ section.title }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ section.description }}</p>
                    </div>
                </div>
            </Card>
        </div>

        <Card class="mt-5">
            <h2 class="text-base font-semibold text-ink">Alur pengajuan teknisi</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-ink-soft">
                <li>Teknisi mengisi spesifikasi laptop dan mengajukannya untuk ditinjau.</li>
                <li>Pengajuan berstatus menunggu dan belum digunakan sistem rekomendasi sampai disetujui admin.</li>
                <li>Admin memeriksa data, lalu menyetujui atau menolak. Jika ditolak, admin memberikan catatan perbaikan.</li>
                <li>Teknisi dapat melihat status dan catatan, memperbaiki spesifikasi yang ditolak, lalu mengajukannya ulang.</li>
            </ol>
        </Card>

        <Card class="mt-5">
            <h2 class="text-base font-semibold text-ink">Catatan penting</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-ink-soft">
                <li>Masukkan model processor dan GPU sesuai sumber spesifikasi; jangan menebak generasi atau model.</li>
                <li>Hanya data terverifikasi yang dipakai sistem untuk menyusun dan menilai rekomendasi.</li>
                <li>Periksa kembali harga, kapasitas RAM dan penyimpanan, berat, serta baterai sebelum mengajukan atau menyimpan.</li>
            </ul>
        </Card>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';

const sections = [
    {
        title: 'Tambah spesifikasi laptop',
        description: 'Buka menu Spesifikasi Laptop lalu pilih tambah data. Isi merek, model, harga, processor, RAM, penyimpanan, graphics, berat, dan kapasitas baterai berdasarkan sumber yang dapat dipercaya.',
    },
    {
        title: 'Periksa dan ubah data',
        description: 'Gunakan pencarian pada daftar katalog untuk menemukan laptop. Buka detail atau edit data yang keliru, lalu simpan perubahan. Pastikan nama model dan seluruh nilai spesifikasi tetap konsisten.',
    },
    {
        title: 'Pahami status verifikasi',
        description: 'Periksa status setiap spesifikasi. Data yang belum diverifikasi dapat dibatasi penggunaannya dalam rekomendasi. Admin meninjau data atau pengajuan sebelum spesifikasi dianggap tepercaya.',
    },
    {
        title: 'Nonaktifkan data yang tidak berlaku',
        description: 'Jika laptop tidak lagi tersedia atau datanya tidak dapat dipastikan, gunakan tindakan nonaktifkan yang tersedia. Jangan hapus atau mengganti spesifikasi dengan nilai perkiraan.',
    },
];
</script>
