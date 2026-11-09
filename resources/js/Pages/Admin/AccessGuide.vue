<template>
    <AdminLayout>
        <PageHeader title="Panduan Hak Akses" subtitle="Perbandingan hak akses berdasarkan role yang diterapkan backend." />

        <Card :padded="false">
            <div class="table-scroll">
                <table class="w-full min-w-[720px]">
                    <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-muted">Kemampuan</th>
                            <th v-for="role in roles" :key="role.name" class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-muted">
                                {{ role.name }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="row in rows" :key="row.label" class="hover:bg-canvas/60 dark:hover:bg-[#2c455f]">
                            <td class="px-6 py-4 text-sm font-medium text-ink">{{ row.label }}</td>
                            <td v-for="(allowed, index) in row.allowed" :key="index" class="px-6 py-4 text-center">
                                <span v-if="allowed" class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <span v-else class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-canvas text-muted dark:bg-[#334e68]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 18 18 6M6 6l12 12" stroke-linecap="round" /></svg>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <Card v-for="role in roleNotes" :key="role.name">
                <h2 class="text-base font-semibold text-ink">{{ role.name }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ role.description }}</p>
            </Card>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';

const roles = [{ name: 'Admin' }, { name: 'Teknisi' }, { name: 'Mahasiswa' }];

// Urutan kolom: Admin, Teknisi, Mahasiswa.
const rows = [
    { label: 'Mengakses panel admin', allowed: [true, false, false] },
    { label: 'Mengelola pengguna & role', allowed: [true, false, false] },
    { label: 'CRUD rule knowledge base', allowed: [true, false, false] },
    { label: 'Simulasi & validasi knowledge base', allowed: [true, false, false] },
    { label: 'Melihat seluruh riwayat diagnosis', allowed: [true, false, false] },
    { label: 'Melihat riwayat diagnosis pribadi', allowed: [true, false, true] },
    { label: 'Menambah & mengubah spesifikasi laptop', allowed: [true, true, false] },
    { label: 'Mengajukan verifikasi spesifikasi', allowed: [true, true, false] },
    { label: 'Melihat status dan catatan pengajuan sendiri', allowed: [true, true, false] },
    { label: 'Menyetujui atau menolak pengajuan spesifikasi', allowed: [true, false, false] },
    { label: 'Menjalankan konsultasi', allowed: [true, true, true] },
];

const roleNotes = [
    { name: 'Admin', description: 'Akses penuh ke panel admin, knowledge base, pengguna, serta menyetujui atau menolak pengajuan spesifikasi teknisi.' },
    { name: 'Teknisi', description: 'Mengajukan spesifikasi laptop, melihat status dan catatan admin, lalu memperbaiki dan mengajukan ulang data yang ditolak. Tidak dapat menyetujui atau menolak pengajuan.' },
    { name: 'Mahasiswa', description: 'Menjalankan konsultasi dan hanya dapat mengakses riwayat diagnosis miliknya sendiri.' },
];
</script>
