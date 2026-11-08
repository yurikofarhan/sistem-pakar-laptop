<template>
    <AdminLayout>
        <PageHeader title="Validasi Knowledge Base" subtitle="Periksa konsistensi rule, operator, tipe nilai, dan duplikasi kondisi.">
            <template #actions>
                <Button :href="route('admin.rules.index')" variant="secondary">Kelola Rule</Button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <article v-for="card in cards" :key="card.label" class="card-surface rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ card.label }}</p>
                <p class="mt-1 text-2xl font-bold text-ink">{{ card.value }}</p>
            </article>
        </div>

        <div
            v-if="summary.errors === 0 && summary.warnings === 0"
            class="mt-6 flex items-start gap-3 rounded-2xl border border-green-300 bg-green-50 p-4 text-green-800 dark:border-green-700 dark:bg-green-900/20 dark:text-green-200"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <div>
                <p class="font-semibold">Knowledge base valid</p>
                <p class="text-sm">Tidak ada error atau warning pada {{ summary.total_rules }} rule.</p>
            </div>
        </div>

        <Card v-else class="mt-6" :padded="false">
            <div class="border-b border-line px-6 py-4">
                <h2 class="text-base font-semibold text-ink">Temuan</h2>
                <p class="text-sm text-ink-soft">{{ issues.length }} rule memiliki catatan.</p>
            </div>

            <ul class="divide-y divide-line">
                <li v-for="row in issues" :key="row.rule_id" class="px-6 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('admin.rules.show', row.rule_id)" class="text-sm font-semibold text-primary hover:underline">
                            {{ row.rule_name }}
                        </Link>
                        <StatusBadge :variant="row.is_active ? 'success' : 'neutral'">
                            {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                        </StatusBadge>
                        <span class="text-xs text-ink-soft">Prioritas {{ row.priority }}</span>
                    </div>

                    <ul class="mt-2 space-y-1.5">
                        <li v-for="(issue, index) in row.issues" :key="index" class="flex items-start gap-2 text-sm">
                            <StatusBadge :variant="issue.level === 'error' ? 'danger' : issue.level === 'warning' ? 'warning' : 'info'">
                                {{ issue.level }}
                            </StatusBadge>
                            <span class="text-ink-soft">{{ issue.message }}</span>
                        </li>
                    </ul>
                </li>
            </ul>
        </Card>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';

interface Issue {
    level: 'error' | 'warning' | 'info';
    message: string;
    condition_id: number | null;
}

interface RuleIssues {
    rule_id: number;
    rule_name: string;
    priority: number;
    is_active: boolean;
    issues: Issue[];
}

const props = defineProps<{
    summary: {
        total_rules: number;
        active_rules: number;
        rules_with_issues: number;
        errors: number;
        warnings: number;
        info: number;
    };
    issues: RuleIssues[];
}>();

const cards = computed(() => [
    { label: 'Total Rule', value: props.summary.total_rules },
    { label: 'Rule Aktif', value: props.summary.active_rules },
    { label: 'Rule Bermasalah', value: props.summary.rules_with_issues },
    { label: 'Error', value: props.summary.errors },
    { label: 'Warning', value: props.summary.warnings },
]);
</script>
