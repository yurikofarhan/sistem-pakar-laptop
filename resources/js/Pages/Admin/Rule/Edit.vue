<template>
    <AdminLayout>
        <div>
            <PageHeader title="Edit Aturan" subtitle="Perbarui metadata, kondisi, dan kesimpulan aturan.">
                <template #actions>
                    <Link
                        :href="route('admin.rules.index')"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        <span aria-hidden="true">←</span>
                        Kembali ke daftar
                    </Link>
                </template>
            </PageHeader>

            <div class="rounded-xl border border-line bg-surface p-6 shadow-sm">
                <RuleForm
                    :initial-data="ruleData"
                    :operators="operators"
                    :array-operators="arrayOperators"
                    :is-edit="true"
                    @cancel="goBackIndex"
                />
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { route } from '@/route';

// Router Inertia tidak bisa dipakai langsung di handler inline template
// (quirk vue-tsc) — bungkus lewat fungsi script-setup.
const goBackIndex = () => router.visit(route('admin.rules.index'));
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import RuleForm from '@/components/RuleForm.vue';

interface Condition {
    id: number;
    fact_key: string;
    operator: string;
    expected_value: string | number | string[];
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

const props = defineProps<{
    rule: Rule;
    operators: string[];
    arrayOperators: string[];
}>();

const ruleData = computed(() => ({
    id: props.rule.id,
    name: props.rule.name,
    description: props.rule.description,
    priority: props.rule.priority,
    is_active: props.rule.is_active,
    activation: props.rule.activation,
    conditions: props.rule.conditions.map(c => ({
        fact_key: c.fact_key,
        operator: c.operator,
        expected_value: c.expected_value as string,
    })),
    conclusions: props.rule.conclusions.map(c => ({
        conclusion_code: c.conclusion_code,
        conclusion_value: typeof c.conclusion_value === 'string'
            ? c.conclusion_value
            : JSON.stringify(c.conclusion_value),
    })),
}));
</script>
