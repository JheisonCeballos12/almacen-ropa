<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';


const props = defineProps({
    customer: { type: Object, required: true },
});

const form = useForm({
    full_name: props.customer.full_name,
    document_type: props.customer.document_type,
    document_number: props.customer.document_number,
    username: props.customer.username ?? '',
    email: props.customer.email,
    phone: props.customer.phone,
    address: props.customer.address,
    city: props.customer.city,
});

const submit = () => {
    form.patch(route('store.profile.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Mi Perfil - Cliente" />

    <StoreLayout>
        <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-stone-200 p-7 shadow-sm">
            <h1 class="text-xl font-bold text-stone-900 mb-1">Mi Perfil de Cliente</h1>
            <p class="text-xs text-stone-500 mb-5">Mantén actualizados tus datos de contacto y entrega.</p>

            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-stone-700 mb-1">Nombre completo *</label>
                    <input v-model="form.full_name" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Tipo documento *</label>
                    <select v-model="form.document_type" class="w-full rounded-lg border-stone-300 text-sm">
                        <option value="CC">CC</option>
                        <option value="CE">CE</option>
                        <option value="NIT">NIT</option>
                        <option value="PP">Pasaporte</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Número documento *</label>
                    <input v-model="form.document_number" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Correo electrónico *</label>
                    <input v-model="form.email" type="email" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Usuario</label>
                    <input v-model="form.username" type="text" class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Teléfono *</label>
                    <input v-model="form.phone" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Ciudad *</label>
                    <input v-model="form.city" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-stone-700 mb-1">Dirección *</label>
                    <input v-model="form.address" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div class="md:col-span-2 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="py-2.5 px-6 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold cursor-pointer"
                    >
                        {{ form.processing ? 'Guardando...' : 'Guardar cambios' }}
                    </button>
                </div>
            </form>
        </div>
    </StoreLayout>
</template>