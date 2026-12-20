<template>
    <AdminLayout>
        <div class="w-full">
            <PageHeader title="Simulasi Forward Chaining" subtitle="Uji fakta dan lihat rule yang terpicu tanpa menyimpan diagnosis." />

            <div class="grid gap-6 xl:grid-cols-2">
                <!-- Input facts -->
                <Card>
                    <h2 class="text-base font-semibold text-ink">Fakta Input</h2>
                    <p class="mt-1 text-sm text-ink-soft">
                        Isi fakta sesuai kebutuhan. Nilai array dipisahkan koma (contoh: <code class="text-xs">vscode, docker</code>).
                    </p>

                    <form class="mt-5 space-y-4" @submit.prevent="runSimulation">
                        <div v-for="key in factKeys" :key="key" class="space-y-1.5">
                            <label :for="`fact-${key}`" class="block text-sm font-medium text-ink">{{ key }}</label>
                            <TextInput :id="`fact-${key}`" v-model="facts[key]" type="text" :placeholder="placeholderFor(key)" />
                        </div>

                        <div class="rounded-xl border border-line bg-canvas p-3 dark:bg-[#334e68]">
                            <label for="custom-facts" class="block text-sm font-medium text-ink">Fakta tambahan (JSON, opsional)</label>
                            <textarea
                                id="custom-facts"
                                v-model="customFacts"
                                rows="3"
                                class="mt-2 w-full rounded-lg border border-line bg-surface px-3 py-2 font-mono text-xs text-ink focus:outline-none focus:ring-2 focus:ring-primary"
                                placeholder='{"usage":"kuliah","graphics_need":"sedang"}'
                            ></textarea>
                            <p v-if="jsonError" class="mt-1 text-xs font-medium text-red-600">{{ jsonError }}</p>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <Button type="button" variant="ghost" @click="reset">Reset</Button>
                            <Button type="submit" variant="primary" :loading="loading">Jalankan Simulasi</Button>
                        </div>
                    </form>
                </Card>

                <!-- Hasil -->
                <div class="space-y-6">
                    <Card>
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-ink">Rule Terpicu</h2>
                            <StatusBadge variant="info">{{ result?.fired_rules?.length ?? 0 }} rule</StatusBadge>
                        </div>

                        <div v-if="result?.fired_rules?.length" class="mt-4 flex flex-wrap gap-2">
                            <span v-for="name in result.fired_rules" :key="name" class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">
                                {{ name }}
                            </span>
                        </div>
                        <p v-else class="mt-4 text-sm text-ink-soft">Belum ada rule terpicu.</p>
                    </Card>

                    <Card>
                        <h2 class="text-base font-semibold text-ink">Perubahan Fakta</h2>
                        <div v-if="result?.inference_log?.length" class="mt-4 space-y-3">
                            <div v-for="(log, index) in result.inference_log" :key="index" class="rounded-xl border border-line p-3">
                                <p class="text-sm font-semibold text-ink">{{ log.rule_name }}</p>
                                <dl class="mt-2 grid grid-cols-2 gap-1 text-xs">
                                    <template v-for="(value, key) in log.new_facts" :key="key">
                                        <dt class="font-mono text-ink-soft">{{ key }}</dt>
                                        <dd class="font-mono font-semibold text-ink">{{ value }}</dd>
                                    </template>
                                </dl>
                            </div>
                        </div>
                        <p v-else class="mt-4 text-sm text-ink-soft">Belum ada fakta baru.</p>
                    </Card>

                    <Card>
                        <h2 class="text-base font-semibold text-ink">Persyaratan Hasil Inferensi</h2>
                        <ul v-if="result?.requirements?.length" class="mt-4 space-y-2">
                            <li v-for="req in result.requirements" :key="req.key" class="flex items-center justify-between gap-3 rounded-xl border border-line px-3 py-2 text-sm">
                                <span class="text-ink-soft">{{ req.label }}</span>
                                <span class="font-semibold text-ink">{{ req.required_label }}</span>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-sm text-ink-soft">Tidak ada persyaratan yang dapat disimpulkan.</p>

                        <div v-if="result?.limitations?.length" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
                            <p class="font-semibold">Keterbatasan</p>
                            <ul class="mt-1 list-disc space-y-1 pl-4">
                                <li v-for="item in result.limitations" :key="item">{{ item }}</li>
                            </ul>
                        </div>
                    </Card>

                    <Card>
                        <h2 class="text-base font-semibold text-ink">Final Facts</h2>
                        <pre class="mt-3 max-h-64 overflow-auto rounded-xl bg-navy p-4 text-xs text-[#F0F4F8]">{{ prettyFinalFacts }}</pre>
                    </Card>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';

interface Requirement {
    key: string;
    label: string;
    required_label: string;
}

interface SimulationResult {
    fired_rules: string[];
    inference_log: Array<{ rule_name: string; new_facts: Record<string, unknown> }>;
    final_facts: Record<string, unknown>;
    requirements: Requirement[];
    limitations: string[];
}

const props = defineProps<{
    factKeys: string[];
}>();

const facts = reactive<Record<string, string>>(
    Object.fromEntries(props.factKeys.map((key) => [key, '']))
);
const customFacts = ref('');
const jsonError = ref('');
const loading = ref(false);
const result = ref<SimulationResult | null>(null);

const placeholders: Record<string, string> = {
    usage: 'kuliah / programming / content-creation / gaming',
    budget_range: '< 10000000 / 10000000 - 15000000 / > 15000000',
    brand: 'any / ASUS / Lenovo / Acer',
    portability: 'high / medium / low',
    application: 'vscode, ms-office',
    secondary_needs: 'gaming, video-editing',
    usage_intensity: 'ringan / sedang / berat',
    graphics_need: 'rendah / sedang / tinggi',
    multitasking: 'rendah / sedang / tinggi',
};

const placeholderFor = (key: string) => placeholders[key] ?? 'Nilai fakta';

const prettyFinalFacts = computed(() =>
    JSON.stringify(result.value?.final_facts ?? {}, null, 2)
);

const readXsrfToken = (): string => {
    const match = document.cookie.match(/(?:^|;\\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const parseValue = (value: string): unknown => {
    const trimmed = value.trim();
    if (trimmed === '') return null;
    if (trimmed.includes(',')) return trimmed.split(',').map((part) => part.trim()).filter(Boolean);
    if (trimmed === 'true') return true;
    if (trimmed === 'false') return false;
    if (/^-?\\d+(\\.\\d+)?$/.test(trimmed)) return Number(trimmed);
    return trimmed;
};

const runSimulation = async () => {
    jsonError.value = '';

    let payload: Record<string, unknown> = {};
    for (const [key, value] of Object.entries(facts)) {
        const parsed = parseValue(value);
        if (parsed !== null) payload[key] = parsed;
    }

    if (customFacts.value.trim() !== '') {
        try {
            const extra = JSON.parse(customFacts.value);
            if (extra && typeof extra === 'object' && !Array.isArray(extra)) {
                payload = { ...payload, ...extra };
            } else {
                jsonError.value = 'Fakta tambahan harus berupa objek JSON.';
                return;
            }
        } catch {
            jsonError.value = 'JSON tidak valid.';
            return;
        }
    }

    loading.value = true;
    try {
        const response = await fetch('/admin/simulation/run', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': readXsrfToken(),
            },
            body: JSON.stringify({ facts: payload }),
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        result.value = (await response.json()) as SimulationResult;
    } catch {
        jsonError.value = 'Gagal menjalankan simulasi. Periksa input lalu coba lagi.';
    } finally {
        loading.value = false;
    }
};

const reset = () => {
    for (const key of props.factKeys) facts[key] = '';
    customFacts.value = '';
    jsonError.value = '';
    result.value = null;
};
</script>
