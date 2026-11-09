<template>
    <AdminLayout>
        <PageHeader title="Panduan Konsultasi" subtitle="Cara mengisi kebutuhan laptop dan memahami hasil rekomendasi." />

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
            <h2 class="text-base font-semibold text-ink">Membaca hasil rekomendasi</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-ink-soft">
                <li>Ringkasan spesifikasi menunjukkan target yang berhasil disimpulkan aturan; komponen tanpa target belum tentu menjadi syarat.</li>
                <li>Tabel Penilaian Spesifikasi membandingkan target dengan data aktual setiap laptop.</li>
                <li>Status “Tidak dinilai” berarti data katalog belum cukup untuk memutuskan, bukan berarti syarat terpenuhi.</li>
                <li>Gunakan bagian Perbandingan untuk melihat perbedaan kandidat. Rekomendasi adalah bantuan memilih; cocokkan kembali spesifikasi dan kebutuhan sebelum membeli.</li>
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
        title: 'Mulai konsultasi',
        description: 'Buka konsultasi laptop dari halaman utama atau dashboard pengguna. Isi pertanyaan bertahap; kolom wajib ditandai pada formulir.',
    },
    {
        title: 'Pilih penggunaan dan aplikasi',
        description: 'Pilih skenario penggunaan yang paling sesuai. Untuk aplikasi, pilih semua aplikasi yang memang akan dipakai agar sistem mempertimbangkan kebutuhannya bersama-sama.',
    },
    {
        title: 'Isi kebutuhan tambahan',
        description: 'Tentukan intensitas penggunaan, kebutuhan graphics, multitasking, anggaran, portabilitas, dan preferensi merek sesuai kebutuhan nyata. Preferensi merek membantu mengurutkan pilihan, bukan selalu menjadi syarat mutlak.',
    },
    {
        title: 'Tinjau sebelum mengirim',
        description: 'Periksa kembali pilihan sebelum mengirim konsultasi. Jika ada masukan yang kurang tepat, kembali ke langkah sebelumnya dan perbaiki jawaban.',
    },
];
</script>
