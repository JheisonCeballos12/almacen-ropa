<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const form = useForm({
    full_name: '',
    document_type: 'CC',
    document_number: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    phone: '',
    address: '',
    city: '',
});

const submit = () => {
    form.post(route('store.register.store'));
};
</script>

<template>
    <Head title="Crear Cuenta - Cliente" />

    <StoreLayout>
        <div class="max-w-2xl mx-auto bg-white rounded-2xl border border-stone-200 p-7 shadow-sm">
            <h1 class="text-xl font-bold text-stone-900 mb-1">Registro de Cliente</h1>
            <p class="text-xs text-stone-500 mb-5">Completa tus datos para realizar pedidos y facturación.</p>

            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-stone-700 mb-1">Nombre completo *</label>
                    <input v-model="form.full_name" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.full_name" class="mt-1 text-xs text-rose-600">{{ form.errors.full_name }}</p>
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
                    <p v-if="form.errors.document_number" class="mt-1 text-xs text-rose-600">{{ form.errors.document_number }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Correo electrónico *</label>
                    <input v-model="form.email" type="email" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Usuario (opcional)</label>
                    <input v-model="form.username" type="text" class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.username" class="mt-1 text-xs text-rose-600">{{ form.errors.username }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Teléfono *</label>
                    <input v-model="form.phone" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Ciudad *</label>
                    <input v-model="form.city" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.city" class="mt-1 text-xs text-rose-600">{{ form.errors.city }}</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-stone-700 mb-1">Dirección *</label>
                    <input v-model="form.address" type="text" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.address" class="mt-1 text-xs text-rose-600">{{ form.errors.address }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Contraseña *</label>
                    <input v-model="form.password" type="password" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Confirmar contraseña *</label>
                    <input v-model="form.password_confirmation" type="password" required class="w-full rounded-lg border-stone-300 text-sm" />
                </div>

                <div class="md:col-span-2 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-2.5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold cursor-pointer"
                    >
                        {{ form.processing ? 'Registrando...' : 'Crear cuenta' }}
                    </button>
                </div>
            </form>

            <p class="text-xs text-stone-600 mt-4 text-center">
                ¿Ya tienes cuenta?
                <Link :href="route('store.login')" class="font-semibold text-stone-900 underline">Inicia sesión</Link>
            </p>
        </div>
    </StoreLayout>
</template>