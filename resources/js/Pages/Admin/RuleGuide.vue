<template>
    <AdminLayout>
        <PageHeader title="Panduan Rule & Validasi" subtitle="Cara mengelola aturan inferensi, menguji pemicu, dan membaca temuan Knowledge Base." />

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
            <h2 class="text-base font-semibold text-ink">Alur pemeriksaan yang disarankan</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-ink-soft">
                <li>Ubah rule seperlunya dan pastikan kondisi serta kesimpulan memakai key dan nilai yang dikenal.</li>
                <li>Jalankan simulasi dengan fakta contoh yang sesuai kondisi rule.</li>
                <li>Periksa rule terpicu dan fakta baru yang dihasilkan.</li>
                <li>Buka Validasi Knowledge Base. Tinjau setiap error atau warning, lalu perbaiki rule terkait.</li>
                <li>Jalankan simulasi dan validasi lagi setelah perubahan.</li>
            </ol>
        </Card>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';

const sections = [
    {
        title: 'Kelola rule',
        description: 'Di menu Rule (Knowledge Base), admin dapat melihat, menambah, mengubah, dan menghapus aturan. Setiap rule berisi kondisi, kesimpulan, prioritas, dan status aktif.',
    },
    {
        title: 'Tulis kondisi dan kesimpulan',
        description: 'Kondisi menentukan fakta yang harus cocok agar rule terpicu. Kesimpulan menambahkan fakta baru, misalnya kelas processor, RAM minimum, jenis GPU, berat maksimum, atau baterai minimum.',
    },
    {
        title: 'Uji lewat simulasi',
        description: 'Masukkan fakta uji di Simulasi Forward Chaining. Periksa rule mana yang terpicu dan kesimpulan apa yang ditambahkan. Simulasi membantu menemukan kondisi yang terlalu ketat atau rule yang tidak pernah terpicu.',
    },
    {
        title: 'Baca hasil validasi',
        description: 'Validasi Knowledge Base memeriksa operator, fact key, nilai, kesimpulan, kondisi kosong, serta duplikasi. Klik Lihat Aturan pada temuan atau Lihat Semua Aturan untuk membuka kondisi dan kesimpulan lengkap.',
    },
];
</script>
