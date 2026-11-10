<template>
    <AppLayout>
        <div class="mx-auto flex max-w-7xl justify-center px-4 py-12 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid w-full max-w-4xl overflow-hidden rounded-3xl border border-line bg-surface shadow-sm lg:grid-cols-2">
                <!-- Panel info -->
                <div class="hidden bg-navy p-10 lg:flex lg:flex-col lg:justify-between">
                    <div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-white">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2" /><path d="M2 20h20" /></svg>
                        </span>
                        <h2 class="mt-6 text-2xl font-bold text-white">Selamat datang kembali</h2>
                        <p class="mt-3 text-sm leading-relaxed text-white/70">
                            Masuk untuk melanjutkan konsultasi dan melihat riwayat diagnosis spesifikasi laptop Anda.
                        </p>
                    </div>
                    <p class="text-xs text-white/50">Metode Forward Chaining · Sistem Pakar Laptop</p>
                </div>

                <!-- Form -->
                <div class="p-6 sm:p-10">
                    <h1 class="text-2xl font-bold tracking-tight text-ink">Masuk ke Akun</h1>
                    <p class="mt-1 text-sm text-ink-soft">
                        Belum punya akun?
                        <Link :href="route('register')" class="font-semibold text-primary hover:underline">Daftar sekarang</Link>
                    </p>

                    <form class="mt-6 space-y-5" @submit.prevent="submitForm">
                        <FormField label="Alamat Email" required :error="errors.email">
                            <TextInput v-model="form.email" type="email" required autocomplete="email" placeholder="nama@email.com" />
                        </FormField>

                        <FormField label="Password" required :error="errors.password">
                            <PasswordInput v-model="form.password" required autocomplete="current-password" placeholder="••••••••" />
                        </FormField>

                        <CheckboxInput id="remember_me" v-model="form.remember" label="Ingat saya" />

                        <Button type="submit" variant="primary" :loading="isLoading" class="w-full">
                            Masuk
                        </Button>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/Button.vue';
import CheckboxInput from '@/components/CheckboxInput.vue';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextInput from '@/components/TextInput.vue';

interface FormState {
    email: string;
    password: string;
    remember: boolean;
}

const form = reactive<FormState>({ email: '', password: '', remember: false });
const errors = ref<Record<string, string>>({});
const isLoading = ref(false);

const submitForm = () => {
    errors.value = {};
    isLoading.value = true;

    router.post(route('login'), { ...form }, {
        onError: (error) => {
            errors.value = error;
            isLoading.value = false;
        },
        onFinish: () => {
            isLoading.value = false;
        },
    });
};
</script>
