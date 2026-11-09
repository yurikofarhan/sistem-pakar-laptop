<template>
  <AdminLayout>
    <div>
      <PageHeader :title="question.label" :subtitle="question.description">
        <template #actions>
          <Link
            href="/admin/questions"
            class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
          >
            <span aria-hidden="true">←</span>
            Kembali ke daftar
          </Link>
          <Link
            :href="route('admin.questions.edit', question.id)"
            class="inline-flex items-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
          >
            Edit Pertanyaan
          </Link>
        </template>
      </PageHeader>

      <!-- Info pertanyaan -->
      <div class="bg-surface border border-line rounded-xl p-6 mb-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
          <div>
            <p class="text-xs font-medium text-ink-soft uppercase tracking-wider mb-2">Field Key</p>
            <p class="font-mono text-sm font-semibold text-ink bg-canvas px-3 py-1 rounded inline-block">{{ question.field_key }}</p>
          </div>
          <div>
            <p class="text-xs font-medium text-ink-soft uppercase tracking-wider mb-2">Tipe Isian</p>
            <p class="font-semibold text-ink">{{ question.input_type === 'single' ? 'Pilihan tunggal' : 'Pilihan ganda' }}</p>
          </div>
          <div>
            <p class="text-xs font-medium text-ink-soft uppercase tracking-wider mb-2">Langkah</p>
            <p class="font-semibold text-ink">{{ question.step }} dari 3</p>
          </div>
          <div>
            <p class="text-xs font-medium text-ink-soft uppercase tracking-wider mb-2">Status</p>
            <span
              :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold',
                question.is_active
                  ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'
                  : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-400',
              ]"
            >
              {{ question.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
        </div>
      </div>

      <!-- Daftar pilihan -->
      <div>
        <h2 class="text-xl font-bold text-ink mb-4">Pilihan Jawaban ({{ question.options.length }})</h2>

        <div class="space-y-3 mb-6">
          <div
            v-for="option in question.options"
            :key="option.id"
            class="bg-surface border border-line rounded-xl p-6 hover:shadow-sm transition-shadow"
          >
            <div class="flex items-start justify-between gap-4">
              <div class="flex-1 min-w-0">
                <p class="font-semibold text-ink text-lg">{{ option.label }}</p>
                <div class="mt-2 space-y-1">
                  <p class="text-sm text-ink-soft">
                    value: <code class="bg-canvas text-ink px-2 py-0.5 rounded font-mono text-xs">{{ option.value }}</code>
                  </p>
                  <p v-if="option.hint" class="text-sm text-ink-soft">{{ option.hint }}</p>
                </div>

                <!-- Rule coverage info -->
                <p v-if="rulesCoverage[option.id]" class="text-xs text-primary mt-3">
                  {{ rulesCoverage[option.id].count }} rule
                  {{ rulesCoverage[option.id].affects_spec ? '(memengaruhi spesifikasi)' : '' }}
                </p>
              </div>
              <div class="flex items-center gap-3">
                <span
                  :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold',
                    option.is_active
                      ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'
                      : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-400',
                  ]"
                >
                  {{ option.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
                <Link
                  v-if="option.is_active"
                  :href="route('admin.questions.options.edit', question.id)"
                  :data="{ option: option.id }"
                  class="px-4 py-2 bg-surface text-ink border border-line rounded-lg text-sm font-medium hover:bg-canvas transition-colors"
                >
                  Edit
                </Link>
              </div>
            </div>
          </div>
        </div>

        <!-- Tombol tambah pilihan -->
        <Link
          :href="route('admin.questions.show', question.id)"
          :data="{ add_option: true }"
          class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors"
        >
          + Tambah Pilihan
        </Link>
      </div>

      <!-- Registry config (read-only) -->
      <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-6 mt-8">
        <h3 class="font-semibold text-blue-900 dark:text-blue-300">Catatan Konfigurasi Registry</h3>
        <p class="text-sm text-blue-800 dark:text-blue-400 mt-2">
          field_key, input_type, dan step pertanyaan ini ditentukan oleh registry sistem
          dan tidak dapat diubah. Jika perlu perubahan fundamental, hubungi administrator teknis.
        </p>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/components/PageHeader.vue';

interface Option {
  id: number;
  value: string;
  label: string;
  hint: string | null;
  sort_order: number;
  is_active: boolean;
}

interface Question {
  id: number;
  field_key: string;
  label: string;
  description: string;
  input_type: string;
  step: number;
  sort_order: number;
  is_required: boolean;
  is_active: boolean;
  options: Option[];
}

interface Props {
  question: Question;
  rulesCoverage: Record<number, { count: number; affects_spec: boolean }>;
  registryConfig: any;
}

defineProps<Props>();
</script>
