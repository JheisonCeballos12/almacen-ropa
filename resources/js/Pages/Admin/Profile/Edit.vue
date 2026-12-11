<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    adminUser: {
        type: Object,
        required: true,
    },
});

const profileForm = useForm({
    name: props.adminUser.name,
    email: props.adminUser.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submitProfile = () => {
    profileForm.patch(route('admin.profile.update'), {
        preserveScroll: true,
    });
};

const submitPassword = () => {
    passwordForm.put(route('admin.profile.password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};
</script>

<template>
    <Head title="Usuario y Perfil - Administración" />

    <AdminLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Usuario y Perfil del Administrador</h1>
        </template>

        <!-- Información general del usuario -->
        <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Resumen de cuenta</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                    <dt class="text-xs text-slate-500">Rol asignado</dt>
                    <dd class="font-semibold text-slate-900 mt-0.5">{{ adminUser.role_name }}</dd>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                    <dt class="text-xs text-slate-500">Estado</dt>
                    <dd class="font-semibold mt-0.5" :class="adminUser.is_active ? 'text-emerald-700' : 'text-rose-700'">
                        {{ adminUser.is_active ? 'Activo' : 'Inactivo' }}
                    </dd>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                    <dt class="text-xs text-slate-500">Fecha de registro</dt>
                    <dd class="font-semibold text-slate-900 mt-0.5">{{ adminUser.created_at ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <!-- Modificar nombre y correo -->
        <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Datos del perfil</h2>
            <p class="text-xs text-slate-500 mb-4">
                Actualiza el nombre y correo electrónico de acceso del administrador.
            </p>

            <form @submit.prevent="submitProfile" class="space-y-4 max-w-xl">
                <div>
                    <label for="admin_name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nombre completo
                    </label>
                    <input
                        id="admin_name"
                        v-model="profileForm.name"
                        type="text"
                        required
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                    <p v-if="profileForm.errors.name" class="mt-1 text-xs text-rose-600">
                        {{ profileForm.errors.name }}
                    </p>
                </div>

                <div>
                    <label for="admin_email" class="block text-sm font-medium text-slate-700 mb-1">
                        Correo electrónico
                    </label>
                    <input
                        id="admin_email"
                        v-model="profileForm.email"
                        type="email"
                        required
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                    <p v-if="profileForm.errors.email" class="mt-1 text-xs text-rose-600">
                        {{ profileForm.errors.email }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="profileForm.processing"
                    class="py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-sm font-semibold transition cursor-pointer"
                >
                    {{ profileForm.processing ? 'Guardando...' : 'Guardar cambios' }}
                </button>
            </form>
        </section>

        <!-- Actualizar contraseña -->
        <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-1">Actualizar contraseña</h2>
            <p class="text-xs text-slate-500 mb-4">
                Usa mínimo 8 caracteres, incluyendo mayúsculas y números.
            </p>

            <form @submit.prevent="submitPassword" class="space-y-4 max-w-xl">
                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">
                        Contraseña actual
                    </label>
                    <input
                        id="current_password"
                        v-model="passwordForm.current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                    <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-rose-600">
                        {{ passwordForm.errors.current_password }}
                    </p>
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">
                        Nueva contraseña
                    </label>
                    <input
                        id="new_password"
                        v-model="passwordForm.password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                    <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-rose-600">
                        {{ passwordForm.errors.password }}
                    </p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                        Confirmar nueva contraseña
                    </label>
                    <input
                        id="password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="passwordForm.processing"
                    class="py-2 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 text-sm font-semibold transition cursor-pointer"
                >
                    {{ passwordForm.processing ? 'Actualizando...' : 'Actualizar contraseña' }}
                </button>
            </form>
        </section>
    </AdminLayout>
</template>