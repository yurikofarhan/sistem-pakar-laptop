<template>
    <AdminLayout>
        <PageHeader title="Validasi Knowledge Base" subtitle="Periksa konsistensi rule, operator, tipe nilai, dan duplikasi kondisi.">
            <template #actions>
                <Button type="button" variant="primary" @click="showAllRules = true">
                    Lihat Semua Aturan ({{ rules.length }})
                </Button>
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
            <div class="flex flex-col gap-3 border-b border-line px-6 py-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink">Temuan</h2>
                    <p class="text-sm text-ink-soft">{{ filteredIssues.length }} dari {{ issues.length }} rule memiliki catatan.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <TextInput v-model="issueSearch" type="search" placeholder="Cari nama atau temuan..." aria-label="Cari temuan validasi" />
                    <SelectInput v-model="issueLevel" aria-label="Filter tingkat temuan" :options="issueLevelOptions" />
                </div>
            </div>

            <ul v-if="filteredIssues.length > 0" class="divide-y divide-line">
                <li v-for="row in filteredIssues" :key="row.rule_id" class="px-6 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('admin.rules.show', row.rule_id)" class="text-sm font-semibold text-primary hover:underline">
                            {{ row.rule_name }}
                        </Link>
                        <StatusBadge :variant="row.is_active ? 'success' : 'neutral'">
                            {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                        </StatusBadge>
                        <span class="text-xs text-ink-soft">Prioritas {{ row.priority }}</span>
                        <Button type="button" variant="secondary" class="px-3 py-1.5 text-xs" @click="openRuleModal(row)">
                            Lihat Aturan
                        </Button>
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
            <div v-else class="px-6 py-8 text-center text-sm text-ink-soft">
                Tidak ada temuan yang cocok dengan pencarian atau filter.
            </div>
        </Card>

        <Modal
            :show="showAllRules"
            title="Semua Aturan Knowledge Base"
            max-width="xl"
            @close="showAllRules = false"
        >
            <div class="max-h-[70vh] space-y-2 overflow-y-auto pr-1">
                <button
                    v-for="rule in rules"
                    :key="rule.rule_id"
                    type="button"
                    class="flex w-full items-center justify-between gap-3 rounded-xl border border-line bg-canvas p-3 text-left hover:border-primary"
                    @click="openRuleModal(rule)"
                >
                    <span class="text-sm font-semibold text-ink">{{ rule.rule_name }}</span>
                    <span class="flex shrink-0 items-center gap-2">
                        <StatusBadge :variant="rule.is_active ? 'success' : 'neutral'">
                            {{ rule.is_active ? 'Aktif' : 'Nonaktif' }}
                        </StatusBadge>
                        <span class="text-xs text-ink-soft">Prioritas {{ rule.priority }}</span>
                    </span>
                </button>
            </div>
            <template #footer>
                <Button variant="secondary" @click="showAllRules = false">Tutup</Button>
            </template>
        </Modal>

        <Modal
            :show="selectedRule !== null"
            :title="selectedRule?.rule_name ?? 'Detail Aturan'"
            max-width="xl"
            @close="selectedRule = null"
        >
            <div v-if="selectedRule" class="max-h-[70vh] space-y-5 overflow-y-auto pr-1">
                <p v-if="selectedRule.description" class="text-sm text-ink-soft">
                    {{ selectedRule.description }}
                </p>
                <p class="text-xs text-ink-soft">
                    {{ selectedRule.is_active ? 'Aktif' : 'Nonaktif' }} · Prioritas {{ selectedRule.priority }}
                </p>

                <section>
                    <h4 class="mb-2 text-sm font-semibold text-ink">Kondisi</h4>
                    <p v-if="selectedRule.conditions.length === 0" class="text-sm text-ink-soft">
                        Tidak ada kondisi — aturan selalu terpicu.
                    </p>
                    <ul v-else class="space-y-2">
                        <li v-for="(condition, index) in selectedRule.conditions" :key="index" class="rounded-xl bg-canvas p-3 text-sm">
                            <span class="font-medium text-ink">{{ condition.fact_key }}</span>
                            <span class="mx-1 text-ink-soft">{{ condition.operator }}</span>
                            <code class="break-all text-primary">{{ formatValue(condition.expected_value) }}</code>
                        </li>
                    </ul>
                </section>

                <section>
                    <h4 class="mb-2 text-sm font-semibold text-ink">Kesimpulan</h4>
                    <p v-if="selectedRule.conclusions.length === 0" class="text-sm text-ink-soft">
                        Belum ada kesimpulan.
                    </p>
                    <ul v-else class="space-y-2">
                        <li v-for="(conclusion, index) in selectedRule.conclusions" :key="index" class="rounded-xl bg-canvas p-3 text-sm">
                            <span class="font-medium text-ink">{{ conclusion.conclusion_code }}</span>
                            <span class="mx-1 text-ink-soft">=</span>
                            <code class="break-all text-primary">{{ formatValue(conclusion.conclusion_value) }}</code>
                            <span v-if="conclusion.confidence !== null" class="ml-2 text-xs text-ink-soft">
                                Keyakinan {{ conclusion.confidence }}
                            </span>
                        </li>
                    </ul>
                </section>
            </div>

            <template #footer>
                <Button variant="secondary" @click="selectedRule = null">Tutup</Button>
                <Button :href="route('admin.rules.show', selectedRule?.rule_id ?? 0)" variant="primary">
                    Buka halaman aturan
                </Button>
            </template>
        </Modal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import SelectInput from '@/components/SelectInput.vue';
import TextInput from '@/components/TextInput.vue';

interface Issue {
    level: 'error' | 'warning' | 'info';
    message: string;
    condition_id: number | null;
}

interface RuleIssues {
    rule_id: number;
    rule_name: string;
    description: string | null;
    priority: number;
    is_active: boolean;
    conditions: Array<{
        fact_key: string;
        operator: string;
        expected_value: unknown;
    }>;
    conclusions: Array<{
        conclusion_code: string;
        conclusion_value: unknown;
        confidence: number | null;
    }>;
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
    rules: Array<Omit<RuleIssues, 'issues'>>;
}>();

const showAllRules = ref(false);
const selectedRule = ref<RuleIssues | null>(null);
const issueSearch = ref('');
const issueLevel = ref('all');

const issueLevelOptions = [
    { value: 'all', label: 'Semua tingkat' },
    { value: 'error', label: 'Error' },
    { value: 'warning', label: 'Warning' },
    { value: 'info', label: 'Info' },
];

const filteredIssues = computed(() => {
    const query = issueSearch.value.trim().toLocaleLowerCase();

    return props.issues.filter((rule) => {
        const matchesLevel = issueLevel.value === 'all'
            || rule.issues.some((issue) => issue.level === issueLevel.value);
        const matchesQuery = query === ''
            || rule.rule_name.toLocaleLowerCase().includes(query)
            || rule.issues.some((issue) => issue.message.toLocaleLowerCase().includes(query));

        return matchesLevel && matchesQuery;
    });
});

const openRuleModal = (rule: RuleIssues): void => {
    selectedRule.value = rule;
};

const formatValue = (value: unknown): string => {
    if (typeof value === 'string') {
        return value;
    }

    return JSON.stringify(value) ?? String(value);
};

const cards = computed(() => [
    { label: 'Total Rule', value: props.summary.total_rules },
    { label: 'Rule Aktif', value: props.summary.active_rules },
    { label: 'Rule Bermasalah', value: props.summary.rules_with_issues },
    { label: 'Error', value: props.summary.errors },
    { label: 'Warning', value: props.summary.warnings },
]);
</script>
