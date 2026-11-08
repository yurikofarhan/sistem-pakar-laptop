<template>
    <AdminLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex items-center mb-8">
                <inertia-link
                    :href="route('admin.rules.index')"
                    class="text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 mr-4"
                >
                    ← Kembali
                </inertia-link>
                <h1 class="text-3xl font-bold text-ink">
                    Tambah Aturan
                </h1>
            </div>

            <div class="bg-surface rounded-xl shadow-sm p-6">
                <RuleForm
                    :operators="operators"
                    :array-operators="arrayOperators"
                    @cancel="goBackIndex"
                />
            </div>
        </div>
    </AdminLayout>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { route } from '@/route';

// Router Inertia tidak bisa dipakai langsung di handler inline template
// (quirk vue-tsc) — bungkus lewat fungsi script-setup.
const goBackIndex = () => router.visit(route('admin.rules.index'));
import AdminLayout from '@/Layouts/AdminLayout.vue';
import RuleForm from '@/components/RuleForm.vue';

defineProps<{
    operators: string[];
    arrayOperators: string[];
}>();
</script>