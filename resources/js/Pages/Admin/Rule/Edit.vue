<template>
    <AdminLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center mb-8">
                <inertia-link
                    :href="route('admin.rules.index')"
                    class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 mr-4"
                >
                    ← Kembali
                </inertia-link>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                    Edit Aturan
                </h1>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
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
import { router } from '@inertiajs/vue3';
import { route } from '@/route';

// Router Inertia tidak bisa dipakai langsung di handler inline template
// (quirk vue-tsc) — bungkus lewat fungsi script-setup.
const goBackIndex = () => router.visit(route('admin.rules.index'));
import AdminLayout from '@/Layouts/AdminLayout.vue';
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
