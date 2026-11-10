<template>
  <AdminLayout>
    <div>
      <PageHeader title="Kelola Pertanyaan & Pilihan" subtitle="Atur pertanyaan dan pilihan jawaban untuk form konsultasi kebutuhan laptop." />

      <!-- Daftar pertanyaan per langkah -->
      <div class="space-y-4">
        <section v-for="step in [1, 2, 3]" :key="step" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
          <button
            type="button"
            class="flex w-full items-center gap-4 bg-primary-soft/50 px-4 py-4 text-left transition hover:bg-primary-soft sm:px-6"
            :aria-expanded="expandedSteps.includes(step)"
            :aria-controls="`questions-step-${step}`"
            @click="toggleStep(step)"
          >
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-base font-bold text-white shadow-sm">{{ step }}</span>
            <span class="min-w-0 flex-1">
              <span class="block text-base font-semibold text-ink sm:text-lg">{{ stepTitle(step) }}</span>
              <span class="mt-0.5 block text-sm text-ink-soft">Langkah {{ step }}</span>
            </span>
            <span class="hidden rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary sm:inline-flex">
              {{ questionsByStep(step).length }} {{ questionsByStep(step).length === 1 ? 'Pertanyaan' : 'Pertanyaan' }}
            </span>
            <svg class="h-5 w-5 shrink-0 text-primary transition-transform" :class="expandedSteps.includes(step) ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>

          <div v-if="expandedSteps.includes(step)" :id="`questions-step-${step}`" class="space-y-3 border-t border-line p-3 sm:p-4">
            <article
              v-for="question in questionsByStep(step)"
              :key="question.id"
              class="rounded-xl border border-line bg-surface p-5 shadow-sm transition-shadow hover:shadow-md sm:p-6"
            >
              <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 flex-1">
                  <h3 class="text-base font-semibold text-ink sm:text-lg">{{ question.label }}</h3>
                  <p class="mt-1 text-sm leading-relaxed text-ink-soft">{{ question.description }}</p>
                  <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                    <span class="rounded-md bg-canvas px-2 py-1 font-mono">{{ question.field_key }}</span>
                    <span>{{ question.input_type === 'single' ? 'Pilihan tunggal' : 'Pilihan ganda' }}</span>
                    <span>{{ question.active_options?.length || 0 }} pilihan</span>
                  </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                  <span
                    :class="[
                      'rounded-full px-3 py-1 text-xs font-semibold',
                      question.is_active
                        ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'
                        : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-400',
                    ]"
                  >
                    {{ question.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                  <Link
                    :href="route('admin.questions.show', question.id)"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                  >
                    Detail
                  </Link>
                  <Link
                    :href="route('admin.questions.edit', question.id)"
                    class="inline-flex items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                  >
                    Edit
                  </Link>
                </div>
              </div>
            </article>
            <p v-if="questionsByStep(step).length === 0" class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-ink-soft">
              Belum ada pertanyaan pada langkah ini.
            </p>
          </div>
        </section>
      </div>

      <!-- Paginasi -->
      <div v-if="questions.links && questions.links.length > 3" class="flex justify-center gap-2 mt-8">
        <Link
          v-for="(link, index) in questions.links"
          :key="link.url || index"
          :href="link.url || '#'"
          :class="[
            'px-4 py-2 rounded-lg border text-sm font-medium transition-colors',
            link.active
              ? 'bg-primary text-white border-primary'
              : 'bg-surface text-ink border-line hover:bg-canvas',
          ]"
        >
          <span v-html="link.label || ''"></span>
        </Link>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/components/PageHeader.vue';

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
  active_options?: any[];
}

interface Props {
  questions: {
    data: Question[];
    links: any[];
  };
}

const props = defineProps<Props>();

const expandedSteps = ref<number[]>([1]);

const toggleStep = (step: number): void => {
  expandedSteps.value = expandedSteps.value.includes(step)
    ? expandedSteps.value.filter((expandedStep) => expandedStep !== step)
    : [...expandedSteps.value, step];
};

const stepTitle = (step: number): string => {
  const titles: Record<number, string> = {
    1: 'Kebutuhan Dasar',
    2: 'Kebutuhan Aplikasi',
    3: 'Preferensi Lainnya',
  };

  return titles[step] ?? `Langkah ${step}`;
};

const questionsByStep = (step: number) =>
  computed(() =>
    props.questions.data.filter((q: Question) => q.step === step)
  ).value;
</script>
