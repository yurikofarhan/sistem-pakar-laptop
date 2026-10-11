<template>
    <div class="relative min-h-screen bg-gray-50 dark:bg-gray-900">
        <div class="absolute top-4 right-4">
            <ThemeToggle />
        </div>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-8 border-b border-gray-200 dark:border-gray-700">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
                        Konsultasi Laptop Mahasiswa
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        Jawab pertanyaan di bawah ini untuk mendapatkan rekomendasi laptop yang paling sesuai dengan kebutuhan akademik Anda.
                    </p>
                </div>

                <form @submit.prevent="submitForm" class="px-6 py-8 space-y-8">
                    <!-- Brand Preference -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Apakah Anda memiliki preferensi merek laptop?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="brand"
                                    value="any"
                                    v-model="form.brand"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Tidak ada preferensi</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="brand"
                                    value="ASUS"
                                    v-model="form.brand"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">ASUS</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="brand"
                                    value="Lenovo"
                                    v-model="form.brand"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Lenovo</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="brand"
                                    value="Acer"
                                    v-model="form.brand"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Acer</span>
                            </label>
                        </div>
                        <p v-if="errors.brand" class="mt-1 text-sm text-red-600">{{ errors.brand }}</p>
                    </div>

                    <!-- Processor -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Processor apa yang Anda butuhkan?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="processor"
                                    value="Intel Core i3"
                                    v-model="form.processor"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Intel Core i3 (untuk tugas ringan)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="processor"
                                    value="Intel Core i5"
                                    v-model="form.processor"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Intel Core i5 (untuk tugas sedang)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="processor"
                                    value="Intel Core i7"
                                    v-model="form.processor"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Intel Core i7 (untuk tugas berat)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="processor"
                                    value="AMD Ryzen 3"
                                    v-model="form.processor"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">AMD Ryzen 3 (untuk tugas ringan)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="processor"
                                    value="AMD Ryzen 5"
                                    v-model="form.processor"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">AMD Ryzen 5 (untuk tugas sedang)</span>
                            </label>
                        </div>
                        <p v-if="errors.processor" class="mt-1 text-sm text-red-600">{{ errors.processor }}</p>
                    </div>

                    <!-- RAM -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Berapa RAM minimum yang Anda butuhkan?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="ram_gb"
                                    value="4"
                                    v-model="form.ram_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">4 GB (untuk tugas sangat ringan)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="ram_gb"
                                    value="8"
                                    v-model="form.ram_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">8 GB (standar untuk mahasiswa)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="ram_gb"
                                    value="16"
                                    v-model="form.ram_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">16 GB (untuk multitasking berat)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="ram_gb"
                                    value="32"
                                    v-model="form.ram_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">32 GB (untuk development/VM)</span>
                            </label>
                        </div>
                        <p v-if="errors.ram_gb" class="mt-1 text-sm text-red-600">{{ errors.ram_gb }}</p>
                    </div>

                    <!-- Storage -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Berapa kapasitas penyimpanan minimum?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="storage_gb"
                                    value="256"
                                    v-model="form.storage_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">256 GB SSD (untuk sistem operasi dan file)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="storage_gb"
                                    value="512"
                                    v-model="form.storage_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">512 GB SSD (cukup untuk mahasiswa)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="storage_gb"
                                    value="1000"
                                    v-model="form.storage_gb"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">1 TB SSD (untuk storage besar)</span>
                            </label>
                        </div>
                        <p v-if="errors.storage_gb" class="mt-1 text-sm text-red-600">{{ errors.storage_gb }}</p>
                    </div>

                    <!-- Budget -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Berapa anggaran maksimal Anda?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="budget_range"
                                    value="< 10000000"
                                    v-model="form.budget_range"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Kurang dari Rp10.000.000</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="budget_range"
                                    value="10000000 - 15000000"
                                    v-model="form.budget_range"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Rp10.000.000 - Rp15.000.000</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="budget_range"
                                    value="> 15000000"
                                    v-model="form.budget_range"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Lebih dari Rp15.000.000</span>
                            </label>
                        </div>
                        <p v-if="errors.budget_range" class="mt-1 text-sm text-red-600">{{ errors.budget_range }}</p>
                    </div>

                    <!-- Usage -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Untuk keperluan utama apa Anda menggunakan laptop?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="usage"
                                    value="kuliah"
                                    v-model="form.usage"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Kuliah dan tugas kampus</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="usage"
                                    value="programming"
                                    v-model="form.usage"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Programming dan development</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="usage"
                                    value="content-creation"
                                    v-model="form.usage"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Content creation (desain, video)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="usage"
                                    value="gaming"
                                    v-model="form.usage"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Gaming</span>
                            </label>
                        </div>
                        <p v-if="errors.usage" class="mt-1 text-sm text-red-600">{{ errors.usage }}</p>
                    </div>

                    <!-- Portability -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Seberapa penting portabilitas untuk Anda?
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="portability"
                                    value="high"
                                    v-model="form.portability"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Sangat penting (ringan, sering dibawa)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="portability"
                                    value="medium"
                                    v-model="form.portability"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Cukup penting (kadang dibawa)</span>
                            </label>
                            <label class="flex items-center">
                                <input
                                    type="radio"
                                    name="portability"
                                    value="low"
                                    v-model="form.portability"
                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Tidak terlalu penting (dikantor)</span>
                            </label>
                        </div>
                        <p v-if="errors.portability" class="mt-1 text-sm text-red-600">{{ errors.portability }}</p>
                    </div>

                    <!-- Submit -->
                    <div class="flex items-center justify-between pt-6">
                        <inertia-link
                            :href="route('/')"
                            class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                        >
                            Batal
                        </inertia-link>
                        <button
                            type="submit"
                            :disabled="isLoading"
                            class="px-6 py-3 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center"
                        >
                            <LoadingSpinner v-if="isLoading" class="-ml-1 mr-2 text-white" />
                            Mulai Diagnosis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, reactive } from 'vue';
import { route } from '@/route';
import LoadingSpinner from '@/components/LoadingSpinner.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';

interface FormState {
    brand: string | null;
    processor: string | null;
    ram_gb: string | null;
    storage_gb: string | null;
    budget_range: string | null;
    usage: string | null;
    portability: string | null;
}

// Laravel mengirim pesan validasi sebagai string per field (Inertia onError).
interface ErrorResponse {
    [key: string]: string | string[];
}

const form = reactive<FormState>({
    brand: null,
    processor: null,
    ram_gb: null,
    storage_gb: null,
    budget_range: null,
    usage: null,
    portability: null,
});

const errors = ref<ErrorResponse>({});
const isLoading = ref(false);

const submitForm = () => {
    errors.value = {};
    isLoading.value = true;

    const inputFacts = Object.fromEntries(
        Object.entries(form).filter(([key, value]) => value !== null)
    );

    router.post(
        route('diagnostic-sessions.store'),
        { input_facts: inputFacts },
        {
            onError: (error) => {
                errors.value = error;
                isLoading.value = false;
            },
            onFinish: () => {
                isLoading.value = false;
            },
        }
    );
};
</script>
