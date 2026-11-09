<template>
    <AdminLayout>
        <div>
            <PageHeader title="Manajemen Pengguna" :subtitle="`${users.total} pengguna terdaftar.`">
                <template #actions>
                    <Link
                        href="/admin/users/create"
                        class="inline-flex items-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        + Buat Akun
                    </Link>
                </template>
            </PageHeader>

            <!-- Search + filter role (debounce pencarian 300ms) -->
            <div class="mb-6">
                <form @submit.prevent="applySearchNow" class="flex flex-col gap-3 sm:flex-row">
                    <TextInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama atau email..."
                        aria-label="Cari pengguna"
                        class="flex-1"
                    />
                    <SelectInput
                        v-model="roleFilter"
                        aria-label="Filter role"
                        class="sm:w-44"
                        :options="roleOptions"
                    />
                    <Button type="submit" variant="secondary">Cari</Button>
                </form>
            </div>

            <!-- Table -->
            <Card v-if="users.data.length > 0" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px]">
                        <thead class="bg-canvas/60 dark:bg-[#1b3047]">
                            <tr>
                                <SortableHeader label="Nama" column="name" :sort="sort" @sort-change="onSortChange" />
                                <SortableHeader label="Email" column="email" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-left text-xs font-medium text-ink-soft uppercase tracking-wider">Role</th>
                                <SortableHeader label="Terdaftar" column="created_at" :sort="sort" @sort-change="onSortChange" />
                                <th class="px-6 py-3 text-right text-xs font-medium text-ink-soft uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-canvas/60 dark:hover:bg-[#2c455f] transition-colors">
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm font-medium text-ink max-w-[14rem] truncate"
                                        :title="user.name"
                                    >
                                        {{ user.name }}
                                        <span v-if="user.id === currentUserId" class="text-xs text-muted dark:text-ink-soft font-normal">(Anda)</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div
                                        class="text-sm text-ink-soft max-w-[16rem] truncate"
                                        :title="user.email"
                                    >
                                        {{ user.email }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <StatusBadge :variant="roleVariant(user.role)">
                                        {{ roleLabel(user.role) }}
                                    </StatusBadge>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-ink-soft whitespace-nowrap">
                                        {{ formatDate(user.created_at) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-3">
                                        <button
                                            @click="confirmRoleChange(user)"
                                            class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300"
                                        >
                                            Ubah Role
                                        </button>
                                        <button
                                            @click="openPasswordModal(user)"
                                            class="text-yellow-600 dark:text-yellow-400 hover:text-yellow-900 dark:hover:text-yellow-300"
                                        >
                                            Reset Password
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination + rentang data + per-page -->
                <div class="px-6 py-4 border-t border-line">
                    <Pagination :links="users.links" :meta="paginationMeta" />
                </div>
            </Card>

            <!-- Empty state: hasil filter vs data benar-benar kosong -->
            <EmptyState
                v-else-if="filtersActive"
                title="Tidak Ada Hasil"
                description="Tidak ada pengguna yang cocok dengan pencarian atau filter role Anda."
            >
                <template #action>
                    <Button variant="secondary" @click="resetFilters">Reset Filter</Button>
                </template>
            </EmptyState>
            <EmptyState
                v-else
                title="Belum Ada Pengguna"
                description="Belum ada pengguna yang terdaftar."
            />
        </div>

        <!-- Role Confirmation Modal -->
        <ConfirmModal
            v-if="roleTarget"
            :show="roleTarget !== null"
            title="Ubah Role Pengguna"
            :confirm-label="isUpdatingRole ? 'Memproses...' : 'Ubah Role'"
            cancel-label="Batal"
            variant="primary"
            :loading="isUpdatingRole"
            @confirm="submitRoleChange"
            @cancel="roleTarget = null"
        >
            <p>
                <strong>{{ roleTarget.name }}</strong> ({{ roleTarget.email }})
                saat ini <strong>{{ roleLabel(roleTarget.role) }}</strong>.
            </p>
            <div class="mt-4">
                <label for="role-select" class="mb-1 block text-sm font-medium text-ink">Role baru</label>
                <SelectInput
                    id="role-select"
                    v-model="roleDraft"
                    :options="roleChangeOptions"
                    :disabled="roleTarget.id === currentUserId"
                />
            </div>
            <p v-if="roleTarget.id === currentUserId" class="mt-2 text-sm text-amber-700 dark:text-amber-300">
                Anda tidak dapat mengubah role akun sendiri melalui halaman ini.
            </p>
        </ConfirmModal>

        <!-- Reset Password Modal -->
        <Modal
            :show="passwordTarget !== null"
            title="Reset Password Pengguna"
            max-width="md"
            @close="closePasswordModal"
        >
            <p class="text-sm text-ink-soft mb-4">
                Tetapkan password baru untuk <strong>{{ passwordTarget?.name }}</strong>
                ({{ passwordTarget?.email }}).
            </p>
            <form class="space-y-4" @submit.prevent="submitPasswordReset">
                <div>
                    <label for="reset-password" class="block text-sm font-medium text-ink mb-1">
                        Password Baru
                    </label>
                    <TextInput
                        id="reset-password"
                        v-model="passwordForm.password"
                        type="password"
                        autocomplete="new-password"
                        :error="passwordErrors.password"
                    />
                    <p v-if="passwordErrors.password" class="mt-2 text-sm text-red-600 dark:text-red-400">
                        {{ passwordErrors.password }}
                    </p>
                </div>
                <div>
                    <label for="reset-password-confirmation" class="block text-sm font-medium text-ink mb-1">
                        Konfirmasi Password
                    </label>
                    <TextInput
                        id="reset-password-confirmation"
                        v-model="passwordForm.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :error="passwordErrors.password_confirmation"
                    />
                    <p v-if="passwordErrors.password_confirmation" class="mt-2 text-sm text-red-600 dark:text-red-400">
                        {{ passwordErrors.password_confirmation }}
                    </p>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <Button variant="secondary" type="button" @click="closePasswordModal">
                        Batal
                    </Button>
                    <Button variant="primary" type="submit" :loading="isResettingPassword">
                        Simpan Password Baru
                    </Button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/Button.vue';
import Card from '@/components/Card.vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import SelectInput from '@/components/SelectInput.vue';
import SortableHeader from '@/components/SortableHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TextInput from '@/components/TextInput.vue';
import type { PaginationLink } from '@/types/pagination';

interface AdminUser {
    id: number;
    name: string;
    email: string;
    role: 'user' | 'mahasiswa' | 'teknisi' | 'admin';
    created_at: string;
}

interface PaginatedUsers {
    data: AdminUser[];
    links: PaginationLink[];
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
}

const props = defineProps<{
    users: PaginatedUsers;
    filters: {
        search: string | null;
        role: string | null;
    };
    sort: string;
}>();

const roleOptions = [
    { value: '', label: 'Semua Role' },
    { value: 'user', label: 'Mahasiswa' },
    { value: 'teknisi', label: 'Teknisi' },
    { value: 'admin', label: 'Admin' },
];

const roleChangeOptions = [
    { value: 'user', label: 'Mahasiswa' },
    { value: 'teknisi', label: 'Teknisi' },
    { value: 'admin', label: 'Admin' },
];

const roleLabel = (role: string): string =>
    role === 'admin' ? 'Admin' : role === 'teknisi' ? 'Teknisi' : 'Mahasiswa';

const roleVariant = (role: string) =>
    role === 'admin' ? 'info' : role === 'teknisi' ? 'warning' : 'neutral';

const searchQuery = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');
const sort = ref(props.sort);

const roleTarget = ref<AdminUser | null>(null);
const roleDraft = ref<string>('user');
const isUpdatingRole = ref(false);

const passwordTarget = ref<AdminUser | null>(null);
const isResettingPassword = ref(false);
const passwordForm = ref({ password: '', password_confirmation: '' });
const passwordErrors = ref<{ password?: string; password_confirmation?: string }>({});

// Id admin yang sedang login — untuk menandai baris "(Anda)" dan
// memblokir pengubahan role sendiri (juga dijaga server).
// Tipe auth berasal dari augmentasi global types/inertia.d.ts.
const page = usePage();
const currentUserId = computed(() => page.props.auth.user?.id ?? null);

const filtersActive = computed(() => Boolean(props.filters.search || props.filters.role));

const paginationMeta = computed(() => ({
    from: props.users.from,
    to: props.users.to,
    total: props.users.total,
    perPage: props.users.per_page,
}));

const formatDate = (value: string): string =>
    new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

/** Terapkan filter + sorting; selalu mulai dari halaman pertama. */
const applyFilters = () => {
    router.get(
        route('admin.users.index'),
        {
            search: searchQuery.value || undefined,
            role: roleFilter.value || undefined,
            sort: sort.value === 'created_at' ? undefined : sort.value,
            per_page: props.users.per_page,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Pencarian debounce 300ms agar tidak mengirim request berlebihan.
let searchDebounce: ReturnType<typeof setTimeout> | null = null;
let lastAppliedSearch = searchQuery.value;

watch(searchQuery, (value) => {
    if (searchDebounce !== null) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        searchDebounce = null;
        if (value === lastAppliedSearch) return;
        lastAppliedSearch = value;
        applyFilters();
    }, 300);
});

onUnmounted(() => {
    if (searchDebounce !== null) clearTimeout(searchDebounce);
});

// Filter role langsung diterapkan saat berubah.
watch(roleFilter, () => {
    lastAppliedSearch = searchQuery.value;
    applyFilters();
});

const applySearchNow = () => {
    if (searchDebounce !== null) {
        clearTimeout(searchDebounce);
        searchDebounce = null;
    }
    lastAppliedSearch = searchQuery.value;
    applyFilters();
};

const onSortChange = (value: string) => {
    sort.value = value;
    applyFilters();
};

const resetFilters = () => {
    searchQuery.value = '';
    roleFilter.value = '';
    lastAppliedSearch = '';
    applyFilters();
};

// ---------------------------------------------------------------
// Ubah role (dengan konfirmasi)
// ---------------------------------------------------------------

const confirmRoleChange = (user: AdminUser) => {
    roleTarget.value = user;
    roleDraft.value = user.role === 'mahasiswa' ? 'user' : user.role;
};

const submitRoleChange = () => {
    if (!roleTarget.value) return;

    isUpdatingRole.value = true;
    router.patch(
        route('admin.users.role', roleTarget.value.id),
        { role: roleDraft.value },
        {
            onFinish: () => {
                isUpdatingRole.value = false;
                roleTarget.value = null;
            },
        }
    );
};

// ---------------------------------------------------------------
// Reset password (modal formulir)
// ---------------------------------------------------------------

const openPasswordModal = (user: AdminUser) => {
    passwordTarget.value = user;
    passwordForm.value = { password: '', password_confirmation: '' };
    passwordErrors.value = {};
};

const closePasswordModal = () => {
    if (isResettingPassword.value) return;
    passwordTarget.value = null;
    passwordForm.value = { password: '', password_confirmation: '' };
    passwordErrors.value = {};
};

const submitPasswordReset = () => {
    if (!passwordTarget.value) return;

    passwordErrors.value = {};
    isResettingPassword.value = true;
    router.patch(
        route('admin.users.password', passwordTarget.value.id),
        passwordForm.value,
        {
            preserveScroll: true,
            onFinish: () => {
                isResettingPassword.value = false;
            },
            onSuccess: () => {
                // Berhasil (flash toast dari Laravel) — tutup modal & bersihkan input.
                closePasswordModal();
            },
            onError: (errors) => {
                // Error validasi tetap inline per-field; password tidak pernah ikut tampil.
                passwordErrors.value = errors as { password?: string; password_confirmation?: string };
            },
        }
    );
};
</script>
