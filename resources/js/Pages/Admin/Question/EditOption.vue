<template>
  <AdminLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <Link :href="route('admin.questions.show', question.id)" class="inline-flex w-fit items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft shadow-sm transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
          <span aria-hidden="true">←</span>
          Kembali ke pertanyaan
        </Link>
        <h1 class="text-2xl font-bold sm:text-3xl">Edit Pilihan Jawaban</h1>
      </div>

      <form @submit.prevent="submit" class="space-y-4 bg-white p-6 rounded-lg border">
        <!-- Label pilihan -->
        <div>
          <label class="block font-semibold text-sm mb-2">Label Pilihan</label>
          <input
            v-model="form.label"
            type="text"
            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            required
          />
          <p v-if="errors.label" class="text-red-500 text-sm mt-1">{{ errors.label }}</p>
        </div>

        <!-- Keterangan -->
        <div>
          <label class="block font-semibold text-sm mb-2">Keterangan (Hint)</label>
          <input
            v-model="form.hint"
            type="text"
            placeholder="Penjelasan tambahan opsional"
            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <p v-if="errors.hint" class="text-red-500 text-sm mt-1">{{ errors.hint }}</p>
        </div>

        <!-- Urutan -->
        <div>
          <label class="block font-semibold text-sm mb-2">Urutan</label>
          <input
            v-model.number="form.sort_order"
            type="number"
            min="0"
            class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            required
          />
          <p v-if="errors.sort_order" class="text-red-500 text-sm mt-1">{{ errors.sort_order }}</p>
        </div>

        <!-- Status aktif -->
        <div class="flex items-center gap-3">
          <input
            v-model="form.is_active"
            type="checkbox"
            id="is_active"
            class="w-4 h-4 rounded"
          />
          <label for="is_active" class="font-semibold text-sm">Aktif (tersedia di form konsultasi)</label>
        </div>

        <!-- Info nilai (read-only) -->
        <div class="bg-gray-50 p-4 rounded-lg border">
          <p class="text-sm text-gray-600 mb-2">Nilai (tidak bisa diubah setelah dibuat):</p>
          <code class="font-mono text-sm font-semibold bg-white px-3 py-2 border rounded">
            {{ option.value }}
          </code>
          <p class="text-xs text-gray-500 mt-2">
            Nilai ini digunakan sebagai fakta dalam sistem pakar.
          </p>
        </div>

        <!-- Tombol -->
        <div class="flex gap-3 pt-4 border-t">
          <button
            type="submit"
            :disabled="processing"
            class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 disabled:opacity-50"
          >
            {{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
          <Link
            :href="route('admin.questions.show', question.id)"
            class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600"
          >
            Batal
          </Link>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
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

const errors = reactive<Record<string, string>>({});
const processing = ref(false);

const submit = () => {
  processing.value = true;
  form.patch(
    route('admin.questions.options.update', props.question.id)
      .replace('{option}', String(props.option.id)),
    {
      onError: (err) => {
        Object.assign(errors, err);
        processing.value = false;
      },
      onSuccess: () => {
        processing.value = false;
      },
    }
  );
};
</script>
