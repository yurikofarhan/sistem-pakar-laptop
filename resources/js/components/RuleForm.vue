<template>
    <form @submit.prevent="submit" class="space-y-6">
        <!-- Rule Metadata -->
        <div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                Metadata Aturan
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Nama <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Prioritas <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.priority"
                        type="number"
                        required
                        min="0"
                        max="9999"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                    />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Lebih tinggi diproses lebih dulu.</p>
                    <p v-if="form.errors.priority" class="mt-1 text-sm text-red-600">{{ form.errors.priority }}</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Deskripsi
                    </label>
                    <textarea
                        v-model="form.description"
                        rows="2"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                    />
                    <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Status
                    </label>
                    <select
                        v-model="form.is_active"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                    >
                        <option :value="true">Aktif</option>
                        <option :value="false">Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Aktivasi
                    </label>
                    <select
                        v-model="form.activation"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                    >
                        <option value="once">Sekali (anti-loop)</option>
                        <option value="reusable">Dapat berulang</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">once: hanya dievaluasi satu kali per sesi.</p>
                </div>
            </div>
        </div>

        <!-- Conditions -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Kondisi <span class="text-red-500">*</span>
                </h3>
                <button
                    type="button"
                    @click="addCondition"
                    class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-700"
                >
                    + Tambah Kondisi
                </button>
            </div>

            <div v-if="form.errors.conditions" class="mb-2 text-sm text-red-600">
                {{ form.errors.conditions }}
            </div>

            <div class="space-y-3">
                <div
                    v-for="(condition, index) in form.conditions"
                    :key="index"
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
                >
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-4">
                            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Fact Key</label>
                            <input
                                v-model="condition.fact_key"
                                type="text"
                                required
                                placeholder="contoh: usage"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Operator</label>
                            <select
                                v-model="condition.operator"
                                required
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            >
                                <option v-for="op in props.operators" :key="op" :value="op">{{ op }}</option>
                            </select>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Expected Value</label>
                            <input
                                v-if="!isArrayOperator(condition.operator)"
                                v-model="condition.expected_value"
                                type="text"
                                required
                                placeholder="contoh: kuliah"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            />
                            <div v-else>
                                <div
                                    v-for="(val, vi) in condition.expected_value"
                                    :key="vi"
                                    class="flex gap-2 mb-2"
                                >
                                    <input
                                        v-model="condition.expected_value[vi]"
                                        type="text"
                                        required
                                        placeholder="nilai"
                                        class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        @click="removeArrayValue(index, vi)"
                                        class="px-2 text-red-600 hover:text-red-700"
                                    >
                                        ×
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    @click="addArrayValue(index)"
                                    class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-700"
                                >
                                    + Tambah Nilai
                                </button>
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-1 flex items-end justify-end">
                            <button
                                type="button"
                                v-if="form.conditions.length > 1"
                                @click="removeCondition(index)"
                                class="text-red-600 hover:text-red-700"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Conclusions -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Kesimpulan <span class="text-red-500">*</span>
                </h3>
                <button
                    type="button"
                    @click="addConclusion"
                    class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-700"
                >
                    + Tambah Kesimpulan
                </button>
            </div>

            <div v-if="form.errors.conclusions" class="mb-2 text-sm text-red-600">
                {{ form.errors.conclusions }}
            </div>

            <div class="space-y-3">
                <div
                    v-for="(conclusion, index) in form.conclusions"
                    :key="index"
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-4"
                >
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-5">
                            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Conclusion Code</label>
                            <input
                                v-model="conclusion.conclusion_code"
                                type="text"
                                required
                                placeholder="contoh: laptop_category"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Conclusion Value</label>
                            <input
                                v-model="conclusion.conclusion_value"
                                type="text"
                                required
                                placeholder="contoh: budget_student"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            />
                        </div>
                        <div class="col-span-12 md:col-span-1 flex items-end justify-end">
                            <button
                                type="button"
                                v-if="form.conclusions.length > 1"
                                @click="removeConclusion(index)"
                                class="text-red-600 hover:text-red-700"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
            <slot name="actions">
                <button
                    type="button"
                    @click="$emit('cancel')"
                    class="px-4 py-2 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors disabled:opacity-50"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </slot>
        </div>
    </form>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { route } from '@/route';

interface Props {
    initialData?: {
        id?: number;
        name: string;
        description: string | null;
        priority: number;
        is_active: boolean;
        activation: string;
        conditions: Array<{
            fact_key: string;
            operator: string;
            expected_value: string | number | string[];
        }>;
        conclusions: Array<{
            conclusion_code: string;
            conclusion_value: string;
        }>;
    };
    operators: string[];
    arrayOperators: string[];
    isEdit?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    initialData: () => ({
        name: '',
        description: null,
        priority: 50,
        is_active: true,
        activation: 'once',
        conditions: [{ fact_key: '', operator: 'equals', expected_value: '' }],
        conclusions: [{ conclusion_code: '', conclusion_value: '' }],
    }),
    isEdit: false,
});

const form = useForm({
    name: props.initialData.name,
    description: props.initialData.description || '',
    priority: props.initialData.priority,
    is_active: props.initialData.is_active,
    activation: props.initialData.activation,
    conditions: props.initialData.conditions.map(c => ({
        ...c,
        expected_value: c.expected_value as string,
    })),
    conclusions: [...props.initialData.conclusions],
});

const isArrayOperator = (op: string): boolean => {
    return props.arrayOperators.includes(op);
};

const addCondition = () => {
    form.conditions.push({ fact_key: '', operator: 'equals', expected_value: '' });
};

const removeCondition = (index: number) => {
    form.conditions.splice(index, 1);
};

const addArrayValue = (conditionIndex: number) => {
    // expected_value dipakai string untuk operator tunggal dan
    // string[] untuk operator array — retipe lokal agar aman ditulis.
    const cond = form.conditions[conditionIndex] as { expected_value: string | string[] };
    if (typeof cond.expected_value === 'string') {
        cond.expected_value = [];
    }
    (cond.expected_value as string[]).push('');
};

const removeArrayValue = (conditionIndex: number, valueIndex: number) => {
    const cond = form.conditions[conditionIndex];
    if (Array.isArray(cond.expected_value)) {
        (cond.expected_value as string[]).splice(valueIndex, 1);
    }
};

const addConclusion = () => {
    form.conclusions.push({ conclusion_code: '', conclusion_value: '' });
};

const removeConclusion = (index: number) => {
    form.conclusions.splice(index, 1);
};

const submit = () => {
    if (props.isEdit && props.initialData.id) {
        form.put(route('admin.rules.update', props.initialData.id));
    } else {
        form.post(route('admin.rules.store'));
    }
};
</script>