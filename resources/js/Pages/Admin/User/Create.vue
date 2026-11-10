<template>
  <AdminLayout>
    <div class="mx-auto flex max-w-7xl justify-center px-4 py-12 sm:px-6 lg:px-8">
      <div class="w-full max-w-lg rounded-3xl border border-line bg-surface p-6 shadow-sm sm:p-10">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Buat Akun Pengguna</h1>
        <div class="mt-5">
          <Link href="/admin/users" class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-ink-soft shadow-sm transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
            <span aria-hidden="true">←</span>
            Kembali ke daftar pengguna
          </Link>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="submit">
          <!-- Nama -->
          <FormField label="Nama Lengkap" required :error="form.errors.name">
            <TextInput
              v-model="form.name"
              type="text"
              required
              autocomplete="name"
              placeholder="Nama lengkap pengguna"
            />
          </FormField>

          <!-- Email -->
          <FormField label="Alamat Email" required :error="form.errors.email">
            <TextInput
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="email@example.com"
            />
          </FormField>

          <!-- Password -->
          <FormField label="Password" required :error="form.errors.password">
            <PasswordInput
              v-model="form.password"
              required
              autocomplete="new-password"
              placeholder="Minimal 8 karakter, mix huruf/angka/simbol"
            />
          </FormField>

          <!-- Password Confirmation -->
          <FormField label="Konfirmasi Password" required :error="form.errors.password_confirmation">
            <PasswordInput
              v-model="form.password_confirmation"
              required
              autocomplete="new-password"
              placeholder="Ulangi password"
            />
          </FormField>

          <!-- Role -->
          <FormField label="Role" required :error="form.errors.role">
            <SelectInput
              v-model="form.role"
              required
              :options="[
                { value: 'user', label: 'User (Mahasiswa)' },
                { value: 'teknisi', label: 'Teknisi' },
                { value: 'admin', label: 'Admin' },
              ]"
            />
          </FormField>

          <Button type="submit" variant="primary" :loading="form.processing" class="w-full">
            Buat Akun
          </Button>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextInput from '@/components/TextInput.vue';
import SelectInput from '@/components/SelectInput.vue';
import Button from '@/components/Button.vue';

interface Props {
  roles: string[];
}

defineProps<Props>();

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'user',
});

const submit = () => {
  form.post(route('admin.users.store'));
};
</script>
