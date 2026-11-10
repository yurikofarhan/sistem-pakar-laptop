<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <FormField label="Brand" required :error="errors.brand">
                <TextInput v-model="form.brand" type="text" required />
            </FormField>

            <FormField label="Model" required :error="errors.model">
                <TextInput v-model="form.model" type="text" required />
            </FormField>

            <FormField label="Harga (Rp)" required :error="errors.price">
                <TextInput v-model="form.price" type="number" required min="0" step="100000" />
            </FormField>

            <FormField label="Processor" required :error="errors.processor">
                <TextInput
                    v-model="form.processor"
                    type="text"
                    required
                    placeholder="Contoh: Intel Core i5"
                />
            </FormField>

            <FormField label="RAM (GB)" required :error="errors.ram_gb">
                <TextInput v-model="form.ram_gb" type="number" required min="0" />
            </FormField>

            <FormField label="Storage (GB)" required :error="errors.storage_gb">
                <TextInput v-model="form.storage_gb" type="number" required min="0" />
            </FormField>

            <FormField label="Graphics" required :error="errors.graphics">
                <TextInput
                    v-model="form.graphics"
                    type="text"
                    required
                    placeholder="Contoh: NVIDIA GeForce RTX 3060"
                />
            </FormField>

            <FormField label="Berat (kg)" required :error="errors.weight_kg">
                <TextInput v-model="form.weight_kg" type="number" required min="0" step="0.1" />
            </FormField>

            <FormField label="Battery (Wh)" :error="errors.battery_wh">
                <TextInput v-model="form.battery_wh" type="number" min="0" />
            </FormField>
        </div>

        <div class="flex justify-end gap-3 pt-6 border-t border-line">
            <slot name="actions">
                <Button variant="ghost" type="button" @click="$emit('cancel')">
                    Batal
                </Button>
                <Button type="submit" :loading="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </Button>
            </slot>
        </div>
    </form>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { route } from '@/route';
import FormField from '@/components/FormField.vue';
import TextInput from '@/components/TextInput.vue';
import Button from '@/components/Button.vue';

interface Props {
    initialData?: {
        id?: number;
        brand: string;
        model: string;
        price: string;
        processor: string;
        ram_gb: number;
        storage_gb: number;
        graphics: string;
        battery_wh: string | null;
        weight_kg: string;
    };
    isEdit?: boolean;
    /** Route penyimpanan; default panel admin. */
    storeRoute?: string;
    /** Route update; default panel admin. */
    updateRoute?: string;
}

const props = withDefaults(defineProps<Props>(), {
    initialData: () => ({
        brand: '',
        model: '',
        price: '',
        processor: '',
        ram_gb: 8,
        storage_gb: 256,
        graphics: '',
        battery_wh: null,
        weight_kg: '1.5',
    }),
    isEdit: false,
    storeRoute: undefined,
    updateRoute: undefined,
});

defineEmits<{
    cancel: [];
}>();

// Field form bertipe string agar sinkron dengan input v-model
// (input number pun menyediakan string). Kontrak request tetap sama:
// backend memvalidasi nilai numerik sebagai integer/numeric.
const form = useForm({
    brand: props.initialData.brand,
    model: props.initialData.model,
    price: props.initialData.price,
    processor: props.initialData.processor,
    ram_gb: String(props.initialData.ram_gb),
    storage_gb: String(props.initialData.storage_gb),
    graphics: props.initialData.graphics,
    battery_wh: props.initialData.battery_wh,
    weight_kg: props.initialData.weight_kg,
});

const errors = form.errors;

const submit = () => {
    if (props.isEdit && props.initialData.id) {
        form.put(props.updateRoute ?? route('admin.laptops.update', props.initialData.id));
    } else {
        form.post(props.storeRoute ?? route('admin.laptops.store'));
    }
};
</script>
