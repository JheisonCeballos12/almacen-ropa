<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('store.login.store'));
};
</script>

<template>
    <Head title="Iniciar Sesión - Cliente" />

    <StoreLayout>
        <div class="max-w-md mx-auto bg-white rounded-2xl border border-stone-200 p-7 shadow-sm">
            <h1 class="text-xl font-bold text-stone-900 mb-1">Ingresar a mi cuenta</h1>
            <p class="text-xs text-stone-500 mb-5">Accede para gestionar tu carrito y tus pedidos.</p>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Correo electrónico</label>
                    <input v-model="form.email" type="email" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Contraseña</label>
                    <input v-model="form.password" type="password" required class="w-full rounded-lg border-stone-300 text-sm" />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-2.5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold cursor-pointer"
                >
                    {{ form.processing ? 'Ingresando...' : 'Iniciar sesión' }}
                </button>
            </form>

            <p class="text-xs text-stone-600 mt-4 text-center">
                ¿No tienes cuenta?
                <Link :href="route('store.register')" class="font-semibold text-stone-900 underline">Regístrate aquí</Link>
            </p>
        </div>
    </StoreLayout>
</template>