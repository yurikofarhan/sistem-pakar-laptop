<template>
  <AdminLayout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <!-- Header -->
      <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center">
        <Link :href="route('admin.questions.show', question.id)" class="inline-flex w-fit items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft shadow-sm transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
          <span aria-hidden="true">←</span>
          Kembali ke pertanyaan
        </Link>
        <h1 class="text-2xl font-bold text-ink sm:text-3xl">Edit Pilihan Jawaban</h1>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <div class="bg-surface border border-line rounded-xl p-6 space-y-6">
          <!-- Label pilihan -->
          <div>
            <label for="option-label" class="block font-semibold text-sm text-ink mb-2">Label Pilihan</label>
            <input
              id="option-label"
              v-model="form.label"
              type="text"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              required
            />
            <p v-if="form.errors.label" class="text-red-500 text-sm mt-1">{{ form.errors.label }}</p>
          </div>

          <!-- Keterangan -->
          <div>
            <label for="option-hint" class="block font-semibold text-sm text-ink mb-2">Keterangan (Hint)</label>
            <input
              id="option-hint"
              v-model="form.hint"
              type="text"
              placeholder="Penjelasan tambahan opsional"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink placeholder:text-ink-soft/60 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
            />
            <p v-if="form.errors.hint" class="text-red-500 text-sm mt-1">{{ form.errors.hint }}</p>
          </div>

          <!-- Urutan -->
          <div>
            <label for="option-sort-order" class="block font-semibold text-sm text-ink mb-2">Urutan</label>
            <input
              id="option-sort-order"
              v-model.number="form.sort_order"
              type="number"
              min="0"
              class="w-full px-4 py-2 bg-canvas border border-line rounded-lg text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
              required
            />
            <p v-if="form.errors.sort_order" class="text-red-500 text-sm mt-1">{{ form.errors.sort_order }}</p>
          </div>

          <!-- Status aktif -->
          <div class="flex items-center gap-3">
            <input
              v-model="form.is_active"
              type="checkbox"
              id="is_active"
              class="w-4 h-4 rounded border-line text-primary focus:ring-primary"
            />
            <label for="is_active" class="font-medium text-sm text-ink">Aktif (tersedia di form konsultasi)</label>
          </div>
        </div>

        <!-- Info nilai (read-only) -->
        <div class="bg-surface border border-line rounded-xl p-6">
          <p class="text-sm font-semibold text-ink mb-4">Nilai (tidak bisa diubah setelah dibuat):</p>
          <code class="font-mono font-semibold text-ink bg-canvas px-2 py-1 rounded border border-line">
            {{ option.value }}
          </code>
          <p class="text-xs text-ink-soft mt-3">
            Nilai ini digunakan sebagai fakta dalam sistem pakar.
          </p>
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
}

interface Option {
  id: number;
  value: string;
  label: string;
  hint: string | null;
  sort_order: number;
  is_active: boolean;
}

interface Props {
  question: Question;
  option: Option;
}

const props = defineProps<Props>();

const form = useForm({
  label: props.option.label,
  hint: props.option.hint || '',
  sort_order: props.option.sort_order,
  is_active: props.option.is_active,
});

const submit = () => {
  form.patch(route('admin.questions.options.update', props.question.id, props.option.id));
};
</script>
