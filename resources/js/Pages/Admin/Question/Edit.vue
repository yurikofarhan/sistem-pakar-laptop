<template>
  <AdminLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <!-- Header -->
      <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center">
        <Link :href="route('admin.questions.show', question.id)" class="inline-flex w-fit items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft shadow-sm transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
          <span aria-hidden="true">←</span>
          Kembali ke detail
        </Link>
        <h1 class="text-2xl font-bold text-ink sm:text-3xl">Edit Pertanyaan</h1>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <div class="bg-surface border border-line rounded-xl p-6 space-y-6">
          <!-- Label -->
          <div>
            <label class="block font-semibold text-sm text-ink mb-2">Label Pertanyaan</label>
            <input
              v-model="form.label"
              type="text"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              required
            />
            <p v-if="form.errors.label" class="text-red-500 text-sm mt-1">{{ form.errors.label }}</p>
          </div>

          <!-- Deskripsi -->
          <div>
            <label class="block font-semibold text-sm text-ink mb-2">Deskripsi</label>
            <textarea
              v-model="form.description"
              rows="3"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            ></textarea>
            <p v-if="form.errors.description" class="text-red-500 text-sm mt-1">{{ form.errors.description }}</p>
          </div>

          <!-- Urutan -->
          <div>
            <label class="block font-semibold text-sm text-ink mb-2">Urutan dalam Langkah</label>
            <input
              v-model.number="form.sort_order"
              type="number"
              min="0"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              required
            />
            <p v-if="form.errors.sort_order" class="text-red-500 text-sm mt-1">{{ form.errors.sort_order }}</p>
          </div>

          <!-- Status wajib -->
          <div class="flex items-center gap-3">
            <input
              v-model="form.is_required"
              type="checkbox"
              id="is_required"
              class="w-4 h-4 rounded border-line text-primary focus:ring-primary"
            />
            <label for="is_required" class="font-medium text-sm text-ink">Wajib diisi</label>
          </div>

          <!-- Status aktif -->
          <div class="flex items-center gap-3">
            <input
              v-model="form.is_active"
              type="checkbox"
              id="is_active"
              class="w-4 h-4 rounded border-line text-primary focus:ring-primary"
            />
            <label for="is_active" class="font-medium text-sm text-ink">Aktif (tampil di form konsultasi)</label>
          </div>
        </div>

        <!-- Info read-only -->
        <div class="bg-canvas border border-line rounded-xl p-6">
          <p class="text-sm font-semibold text-ink mb-4">Konfigurasi tetap (tidak bisa diubah):</p>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
              <p class="text-ink-soft mb-1">Field Key</p>
              <code class="font-mono font-semibold text-ink bg-surface px-2 py-1 rounded">{{ question.field_key }}</code>
            </div>
            <div>
              <p class="text-ink-soft mb-1">Tipe Isian</p>
              <p class="font-semibold text-ink">{{ question.input_type === 'single' ? 'Pilihan tunggal' : 'Pilihan ganda' }}</p>
            </div>
            <div>
              <p class="text-ink-soft mb-1">Langkah</p>
              <p class="font-semibold text-ink">{{ question.step }} dari 3</p>
            </div>
          </div>
        </div>

        <!-- Tombol -->
        <div class="flex gap-3">
          <button
            type="submit"
            :disabled="form.processing"
            class="px-6 py-2.5 bg-primary text-white rounded-lg font-medium hover:bg-primary-hover disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
          <Link
            :href="route('admin.questions.show', question.id)"
            class="px-6 py-2.5 bg-surface text-ink border border-line rounded-lg font-medium hover:bg-canvas transition-colors"
          >
            Batal
          </Link>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';

interface Question {
  id: number;
  field_key: string;
  label: string;
  description: string | null;
  input_type: string;
  step: number;
  sort_order: number;
  is_required: boolean;
  is_active: boolean;
}

interface Props {
  question: Question;
  registryConfig: any;
}

const props = defineProps<Props>();

const form = useForm({
  label: props.question.label,
  description: props.question.description || '',
  sort_order: props.question.sort_order,
  is_required: props.question.is_required,
  is_active: props.question.is_active,
});

const submit = () => {
  form.patch(route('admin.questions.update', props.question.id));
};
</script>
