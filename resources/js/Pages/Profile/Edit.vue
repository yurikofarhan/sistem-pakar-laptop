<template>
    <AppLayout>
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
            <PageHeader title="Profil Saya" subtitle="Kelola informasi akun dan keamanan password." />

            <div class="space-y-6">
                <Card>
                    <div class="flex items-center gap-4">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-soft text-lg font-bold text-primary">
                            {{ initials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-lg font-semibold text-ink">{{ user.name }}</p>
                            <p class="truncate text-sm text-ink-soft">{{ user.email }}</p>
                            <StatusBadge variant="info" class="mt-1">{{ roleLabel }}</StatusBadge>
                        </div>
                    </div>
                </Card>

                <Card>
                    <h2 class="text-base font-semibold text-ink">Informasi Akun</h2>
                    <p class="mt-1 text-sm text-ink-soft">Perbarui nama dan alamat email Anda.</p>

                    <form class="mt-5 space-y-5" @submit.prevent="submitProfile">
                        <FormField label="Nama Lengkap" required :error="profileErrors.name">
                            <TextInput v-model="profileForm.name" type="text" required autocomplete="name" />
                        </FormField>
                        <FormField label="Alamat Email" required :error="profileErrors.email">
                            <TextInput v-model="profileForm.email" type="email" required autocomplete="email" />
                        </FormField>
                        <div class="flex justify-end">
                            <Button type="submit" variant="primary" :loading="savingProfile">Simpan Perubahan</Button>
                        </div>
                    </form>
                </Card>

                <Card>
                    <h2 class="text-base font-semibold text-ink">Ubah Password</h2>
                    <p class="mt-1 text-sm text-ink-soft">Gunakan password yang kuat dan tidak dipakai di tempat lain.</p>

                    <form class="mt-5 space-y-5" @submit.prevent="submitPassword">
                        <FormField label="Password Saat Ini" required :error="passwordErrors.current_password">
                            <PasswordInput v-model="passwordForm.current_password" required autocomplete="current-password" />
                        </FormField>
                        <FormField label="Password Baru" required :error="passwordErrors.password">
                            <PasswordInput v-model="passwordForm.password" required autocomplete="new-password" />
                        </FormField>
                        <FormField label="Konfirmasi Password Baru" required :error="passwordErrors.password_confirmation">
                            <PasswordInput v-model="passwordForm.password_confirmation" required autocomplete="new-password" />
                        </FormField>
                        <div class="flex justify-end">
                            <Button type="submit" variant="primary" :loading="savingPassword">Perbarui Password</Button>
                        </div>
                    </form>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextInput from '@/components/TextInput.vue';

interface ProfileUser {
    id: number;
    name: string;
    email: string;
    role: string;
}

const props = defineProps<{ user: ProfileUser }>();

const profileForm = reactive({ name: props.user.name, email: props.user.email });
const passwordForm = reactive({ current_password: '', password: '', password_confirmation: '' });
const profileErrors = ref<Record<string, string>>({});
const passwordErrors = ref<Record<string, string>>({});
const savingProfile = ref(false);
const savingPassword = ref(false);

const initials = computed(() =>
    props.user.name.split(' ').map((part) => part.charAt(0)).join('').slice(0, 2).toUpperCase()
);

const roleLabel = computed(() =>
    props.user.role === 'admin' ? 'Admin' : props.user.role === 'teknisi' ? 'Teknisi' : 'Mahasiswa'
);

const submitProfile = () => {
    profileErrors.value = {};
    savingProfile.value = true;
    router.patch(route('profile.update'), { ...profileForm }, {
        preserveScroll: true,
        onError: (errors) => {
            profileErrors.value = errors;
        },
        onFinish: () => {
            savingProfile.value = false;
        },
    });
};

const submitPassword = () => {
    passwordErrors.value = {};
    savingPassword.value = true;
    router.patch(route('profile.password'), { ...passwordForm }, {
        preserveScroll: true,
        onError: (errors) => {
            passwordErrors.value = errors;
        },
        onSuccess: () => {
            passwordForm.current_password = '';
            passwordForm.password = '';
            passwordForm.password_confirmation = '';
        },
        onFinish: () => {
            savingPassword.value = false;
        },
    });
};
</script>
