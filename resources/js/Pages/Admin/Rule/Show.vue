<template>
    <AdminLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center">
                    <inertia-link
                        :href="route('admin.rules.index')"
                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 mr-4"
                    >
                        ← Kembali
                    </inertia-link>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                            {{ rule.name }}
                        </h1>
                        <p v-if="rule.description" class="text-gray-600 dark:text-gray-400 mt-1">
                            {{ rule.description }}
                        </p>
                    </div>
                </div>
                <inertia-link
                    :href="route('admin.rules.edit', rule.id)"
                    class="inline-flex items-center px-4 py-2 bg-yellow-600 text-white font-medium rounded-lg hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 transition-colors"
                >
                    Edit
                </inertia-link>
            </div>

            <div class="space-y-6">
                <!-- Rule Metadata -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Metadata
                    </h2>
                    <dl class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Prioritas</dt>
                            <dd class="text-base text-gray-900 dark:text-white mt-1">{{ rule.priority }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="text-base text-gray-900 dark:text-white mt-1">
                                <span
                                    :class="[
                                        'px-2 inline-flex text-xs leading-5 font-semibold rounded-full',
                                        rule.is_active
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                            : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                                    ]"
                                >
                                    {{ rule.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Aktivasi</dt>
                            <dd class="text-base text-gray-900 dark:text-white mt-1">{{ rule.activation }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Conditions -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Kondisi ({{ rule.conditions.length }})
                    </h2>
                    <div v-if="rule.conditions.length > 0" class="space-y-3">
                        <div
                            v-for="(condition, index) in rule.conditions"
                            :key="condition.id"
                            class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
                        >
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Kondisi #{{ index + 1 }}</div>
                                    <div class="mt-2">
                                        <code class="text-base text-gray-900 dark:text-white font-mono">
                                            <span class="text-indigo-600 dark:text-indigo-400">{{ condition.fact_key }}</span>
                                            <span class="mx-2 text-gray-400">{{ condition.operator }}</span>
                                            <span class="text-green-600 dark:text-green-400">{{ formatValue(condition.expected_value) }}</span>
                                        </code>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ condition.operator }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada kondisi.
                    </p>
                </div>

                <!-- Conclusions -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Kesimpulan ({{ rule.conclusions.length }})
                    </h2>
                    <div v-if="rule.conclusions.length > 0" class="space-y-3">
                        <div
                            v-for="(conclusion, index) in rule.conclusions"
                            :key="conclusion.id"
                            class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
                        >
                            <div class="text-sm text-gray-500 dark:text-gray-400">Kesimpulan #{{ index + 1 }}</div>
                            <div class="mt-2">
                                <code class="text-base text-gray-900 dark:text-white font-mono">
                                    <span class="text-indigo-600 dark:text-indigo-400">{{ conclusion.conclusion_code }}</span>
                                    <span class="mx-2 text-gray-400">=</span>
                                    <span class="text-green-600 dark:text-green-400">{{ formatValue(conclusion.conclusion_value) }}</span>
                                </code>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada kesimpulan.
                    </p>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import AdminLayout from '@/Layouts/AdminLayout.vue';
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