<template>
    <AdminLayout>
        <PageHeader title="Verifikasi Spesifikasi" subtitle="Tinjau pengajuan laptop dari teknisi. Persetujuan hanya dapat dilakukan admin." />

        <Card v-if="specs.data.length" :padded="false">
            <ul class="divide-y divide-line">
                <li v-for="spec in specs.data" :key="spec.id" class="px-6 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-semibold text-ink">{{ spec.brand }} {{ spec.model }}</h2>
                                <StatusBadge variant="warning">Menunggu</StatusBadge>
                            </div>
                            <p class="mt-1 text-sm text-ink-soft">
                                Diajukan oleh {{ spec.submitter?.name ?? '—' }} ·
                                {{ formatDate(spec.created_at) }}
                            </p>

                            <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-4">
                                <div><dt class="text-xs text-muted">Processor</dt><dd class="text-ink">{{ spec.processor }}</dd></div>
                                <div><dt class="text-xs text-muted">RAM</dt><dd class="text-ink">{{ spec.ram_gb }} GB</dd></div>
                                <div><dt class="text-xs text-muted">Storage</dt><dd class="text-ink">{{ spec.storage_gb }} GB</dd></div>
                                <div><dt class="text-xs text-muted">Graphics</dt><dd class="text-ink">{{ spec.graphics }}</dd></div>
                            </dl>
                        </div>

                        <div class="flex shrink-0 flex-col items-start gap-3 sm:flex-row sm:items-center lg:flex-col lg:items-end">
                            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">
                                Menunggu persetujuan admin
                            </p>
                            <div class="flex items-center gap-2">
                                <Button variant="primary" :disabled="processing" @click="openApprove(spec)">Setujui</Button>
                                <Button variant="danger" :disabled="processing" @click="openReject(spec)">Tolak</Button>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
            <div class="border-t border-line px-6 py-4">
                <Pagination :links="specs.links" :meta="paginationMeta" />
            </div>
        </Card>

        <EmptyState v-else title="Tidak Ada Pengajuan" description="Semua pengajuan sudah ditinjau atau belum ada pengajuan baru." />

        <Modal :show="approveTarget !== null" title="Setujui Spesifikasi" @close="closeModal">
            <p class="text-sm text-ink-soft">
                Spesifikasi <strong class="text-ink">{{ approveTarget?.brand }} {{ approveTarget?.model }}</strong>
                akan ditandai terverifikasi dan dapat dipakai untuk rekomendasi.
            </p>
            <FormField label="Catatan (opsional)" class="mt-4">
                <TextInput v-model="note" type="text" placeholder="Catatan verifikasi" />
            </FormField>
            <template #footer>
                <Button variant="secondary" @click="closeModal">Batal</Button>
                <Button variant="primary" :loading="processing" @click="approve">Setujui</Button>
            </template>
        </Modal>

        <Modal :show="rejectTarget !== null" title="Tolak Pengajuan" @close="closeModal">
            <p class="text-sm text-ink-soft">
                Pengajuan <strong class="text-ink">{{ rejectTarget?.brand }} {{ rejectTarget?.model }}</strong>
                akan ditolak. Alasan wajib diisi.
            </p>
            <FormField label="Alasan penolakan" required :error="noteError" class="mt-4">
                <textarea
                    v-model="note"
                    rows="3"
                    class="w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary"
                    placeholder="Jelaskan alasan penolakan..."
                ></textarea>
            </FormField>
            <template #footer>
                <Button variant="secondary" @click="closeModal">Batal</Button>
                <Button variant="danger" :loading="processing" @click="reject">Tolak Pengajuan</Button>
            </template>
        </Modal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/FormField.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface Spec {
    id: number;
    brand: string;
    model: string;
    processor: string;
    ram_gb: number;
    storage_gb: number;
    graphics: string;
    created_at: string;
    submitter?: { name: string } | null;
}

const props = defineProps<{
    specs: {
        data: Spec[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
        per_page: number;
    };
}>();

const paginationMeta = computed(() => ({
    from: props.specs.from,
    to: props.specs.to,
    total: props.specs.total,
    perPage: props.specs.per_page,
}));

const approveTarget = ref<Spec | null>(null);
const rejectTarget = ref<Spec | null>(null);
const note = ref('');
const noteError = ref('');
const processing = ref(false);

const openApprove = (spec: Spec) => {
    approveTarget.value = spec;
    note.value = '';
    noteError.value = '';
};

const openReject = (spec: Spec) => {
    rejectTarget.value = spec;
    note.value = '';
    noteError.value = '';
};

const closeModal = () => {
    approveTarget.value = null;
    rejectTarget.value = null;
    note.value = '';
    noteError.value = '';
};

const approve = () => {
    if (!approveTarget.value) return;
    processing.value = true;
    router.patch(route('admin.verifications.approve', approveTarget.value.id), { note: note.value || null }, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            closeModal();
        },
    });
};

const reject = () => {
    if (!rejectTarget.value) return;
    if (note.value.trim() === '') {
        noteError.value = 'Alasan penolakan wajib diisi.';
        return;
    }
    noteError.value = '';
    processing.value = true;
    router.patch(route('admin.verifications.reject', rejectTarget.value.id), { note: note.value }, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            closeModal();
        },
    });
};

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
