<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
        default: null,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('admin.login.store'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Acceso Administrativo" />

    <div class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-8">
            <div class="mb-6">
                <span class="inline-block text-xs font-semibold uppercase tracking-widest text-amber-600 bg-amber-50 px-2.5 py-1 rounded">
                    Acceso Exclusivo
                </span>
                <h1 class="text-2xl font-bold text-slate-900 mt-3">
                    Panel Administrativo
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    Ingresa con las credenciales del administrador del almacén.
                </p>
            </div>

            <div
                v-if="status"
                class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs text-emerald-800"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                        Correo electrónico
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        autocomplete="username"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        placeholder="admin@almacenropa.local"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        Contraseña
                    </label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input
                            type="checkbox"
                            v-model="form.remember"
                            class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        />
                        <span>Recordar sesión</span>
                    </label>

                    <Link :href="route('home')" class="text-xs text-slate-500 hover:text-slate-800">
                        Volver al inicio
                    </Link>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-2.5 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-sm font-semibold transition cursor-pointer"
                >
                    {{ form.processing ? 'Ingresando...' : 'Iniciar sesión' }}
                </button>
            </form>
        </div>
    </div>
</template>