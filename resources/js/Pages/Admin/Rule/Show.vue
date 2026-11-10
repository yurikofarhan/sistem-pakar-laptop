<template>
    <AdminLayout>
        <div>
            <PageHeader :title="rule.name" :subtitle="rule.description || undefined">
                <template #actions>
                    <Link
                        :href="route('admin.rules.index')"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        <span aria-hidden="true">←</span>
                        Kembali ke daftar
                    </Link>
                    <Link
                        :href="route('admin.rules.edit', rule.id)"
                        class="inline-flex items-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Edit
                    </Link>
                </template>
            </PageHeader>

            <div class="space-y-6">
                <!-- Rule Metadata -->
                <div class="bg-surface rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-ink mb-4">
                        Metadata
                    </h2>
                    <dl class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <dt class="text-sm text-ink-soft">Prioritas</dt>
                            <dd class="text-base text-ink mt-1">{{ rule.priority }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-ink-soft">Status</dt>
                            <dd class="text-base text-ink mt-1">
                                <span
                                    :class="[
                                        'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                        rule.is_active
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                            : 'bg-canvas text-gray-800 dark:bg-[#334e68] dark:text-[#BCCCDC]'
                                    ]"
                                >
                                    {{ rule.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-ink-soft">Aktivasi</dt>
                            <dd class="text-base text-ink mt-1">{{ rule.activation }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Conditions -->
                <div class="bg-surface rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-ink mb-4">
                        Kondisi ({{ rule.conditions.length }})
                    </h2>
                    <div v-if="rule.conditions.length > 0" class="space-y-3">
                        <div
                            v-for="(condition, index) in rule.conditions"
                            :key="condition.id"
                            class="border border-line rounded-lg p-4"
                        >
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="text-sm text-ink-soft">Kondisi #{{ index + 1 }}</div>
                                    <div class="mt-2">
                                        <code class="text-base text-ink font-mono">
                                            <span class="text-blue-600 dark:text-blue-400">{{ condition.fact_key }}</span>
                                            <span class="mx-2 text-muted">{{ condition.operator }}</span>
                                            <span class="text-green-600 dark:text-green-400">{{ formatValue(condition.expected_value) }}</span>
                                        </code>
                                    </div>
                                </div>
                                <span class="text-xs text-ink-soft">{{ condition.operator }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ink-soft">
                        Tidak ada kondisi.
                    </p>
                </div>

                <!-- Conclusions -->
                <div class="bg-surface rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-ink mb-4">
                        Kesimpulan ({{ rule.conclusions.length }})
                    </h2>
                    <div v-if="rule.conclusions.length > 0" class="space-y-3">
                        <div
                            v-for="(conclusion, index) in rule.conclusions"
                            :key="conclusion.id"
                            class="border border-line rounded-lg p-4"
                        >
                            <div class="text-sm text-ink-soft">Kesimpulan #{{ index + 1 }}</div>
                            <div class="mt-2">
                                <code class="text-base text-ink font-mono">
                                    <span class="text-blue-600 dark:text-blue-400">{{ conclusion.conclusion_code }}</span>
                                    <span class="mx-2 text-muted">=</span>
                                    <span class="text-green-600 dark:text-green-400">{{ formatValue(conclusion.conclusion_value) }}</span>
                                </code>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ink-soft">
                        Tidak ada kesimpulan.
                    </p>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import { route } from '@/route';

interface Condition {
    id: number;
    fact_key: string;
    operator: string;
    expected_value: string | string[] | number;
}

interface Conclusion {
    id: number;
    conclusion_code: string;
    conclusion_value: string;
}

interface Rule {
    id: number;
    name: string;
    description: string | null;
    priority: number;
    is_active: boolean;
    activation: string;
    conditions: Condition[];
    conclusions: Conclusion[];
}

defineProps<{
    rule: Rule;
}>();

const formatValue = (val: string | string[] | number): string => {
    if (Array.isArray(val)) return JSON.stringify(val);
    return String(val);
};
</script>