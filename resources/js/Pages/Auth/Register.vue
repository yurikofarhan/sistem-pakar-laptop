<template>
    <AppLayout>
        <div class="mx-auto flex max-w-7xl justify-center px-4 py-12 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid w-full max-w-4xl overflow-hidden rounded-3xl border border-line bg-surface shadow-sm lg:grid-cols-2">
                <div class="hidden bg-navy p-10 lg:flex lg:flex-col lg:justify-between">
                    <div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-white">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2" /><path d="M2 20h20" /></svg>
                        </span>
                        <h2 class="mt-6 text-2xl font-bold text-white">Mulai perjalanan Anda</h2>
                        <p class="mt-3 text-sm leading-relaxed text-white/70">
                            Buat akun mahasiswa untuk menyimpan riwayat konsultasi dan rekomendasi spesifikasi laptop.
                        </p>
                    </div>
                    <p class="text-xs text-white/50">Registrasi publik selalu menghasilkan role mahasiswa.</p>
                </div>

                <div class="p-6 sm:p-10">
                    <h1 class="text-2xl font-bold tracking-tight text-ink">Daftar Akun Baru</h1>
                    <p class="mt-1 text-sm text-ink-soft">
                        Sudah punya akun?
                        <Link :href="route('login')" class="font-semibold text-primary hover:underline">Masuk</Link>
                    </p>

                    <form class="mt-6 space-y-5" @submit.prevent="submitForm">
                        <FormField label="Nama Lengkap" required :error="errors.name">
                            <TextInput v-model="form.name" type="text" required autocomplete="name" placeholder="Nama lengkap" />
                        </FormField>

                        <FormField label="Alamat Email" required :error="errors.email">
                            <TextInput v-model="form.email" type="email" required autocomplete="email" placeholder="nama@email.com" />
                        </FormField>

                        <FormField label="Password" required :error="errors.password">
                            <PasswordInput v-model="form.password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
                        </FormField>

                        <FormField label="Konfirmasi Password" required :error="errors.password_confirmation">
                            <PasswordInput v-model="form.password_confirmation" required autocomplete="new-password" placeholder="Ulangi password" />
                        </FormField>

                        <Button type="submit" variant="primary" :loading="isLoading" class="w-full">
                            Daftar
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
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextInput from '@/components/TextInput.vue';

interface FormState {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

const form = reactive<FormState>({ name: '', email: '', password: '', password_confirmation: '' });
const errors = ref<Record<string, string>>({});
const isLoading = ref(false);

const submitForm = () => {
    errors.value = {};
    isLoading.value = true;

    router.post(route('register'), { ...form }, {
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
