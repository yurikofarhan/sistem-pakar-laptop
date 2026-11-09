<template>
    <AdminLayout>
        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
            <div class="mb-6">
                <Link
                    :href="route('admin.rules.index')"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-ink-soft transition hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    <span aria-hidden="true">←</span>
                    Kembali ke daftar aturan
                </Link>
                <h1 class="mt-3 text-2xl font-bold text-ink sm:text-3xl">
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
import { Link, router } from '@inertiajs/vue3';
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