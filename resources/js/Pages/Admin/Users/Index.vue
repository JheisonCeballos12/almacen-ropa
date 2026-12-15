<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ToastNotification from '@/Components/ToastNotification.vue';

const props = defineProps({
    users: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const page = usePage();
const currentAdminId = page.props.auth?.admin?.id ?? null;

const search = ref(props.filters.search ?? '');
const showModal = ref(false);
const editingUser = ref(null);

const form = useForm({
    role_id: props.roles[0]?.id ?? '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_active: true,
});

const applySearch = () => {
    router.get(route('admin.users.index'), { search: search.value.trim() }, { preserveState: true, replace: true });
};

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role_id = props.roles[0]?.id ?? '';
    form.is_active = true;
    showModal.value = true;
};

const openEditModal = (user) => {
    editingUser.value = user;
    form.clearErrors();
    form.role_id = user.role_id;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.is_active = Boolean(user.is_active);
    showModal.value = true;
};

const submitUser = () => {
    if (editingUser.value) {
        form.put(route('admin.users.update', editingUser.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
                form.reset('password', 'password_confirmation');
            },
        });
    } else {
        form.post(route('admin.users.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const toggleStatus = (user) => {
    router.patch(route('admin.users.toggle-status', user.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Usuarios del Sistema" />

    <AdminLayout>
        <ToastNotification />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full">
                <div>
                    <h1 class="font-serif text-xl font-bold text-stone-900">Usuarios del Sistema</h1>
                    <p class="text-xs text-stone-500">
                        Crea y administra cuentas internas del equipo del almacén y sus roles de acceso.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="py-2.5 px-4 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 text-white text-xs font-bold transition cursor-pointer"
                >
                    + Crear usuario
                </button>
            </div>
        </template>

        <div class="space-y-4">
            <div class="bg-white rounded-2xl border border-stone-200/90 p-4 shadow-2xs flex gap-3 max-w-lg">
                <input
                    v-model="search"
                    @keyup.enter="applySearch"
                    type="text"
                    placeholder="Buscar por nombre o correo..."
                    class="flex-1 rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />
                <button
                    type="button"
                    @click="applySearch"
                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-bold cursor-pointer"
                >
                    Buscar
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                <div class="max-h-[32rem] overflow-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="bg-stone-900 text-stone-200 text-[11px] uppercase tracking-wider sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3.5">Nombre</th>
                                <th class="px-4 py-3.5">Correo de acceso</th>
                                <th class="px-4 py-3.5">Rol</th>
                                <th class="px-4 py-3.5 text-center">Estado</th>
                                <th class="px-4 py-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="u in users.data" :key="u.id" class="hover:bg-stone-50">
                                <td class="px-4 py-3 font-semibold text-stone-900">
                                    {{ u.name }}
                                    <span v-if="u.id === currentAdminId" class="ml-1.5 text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                        Tú
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-600">{{ u.email }}</td>
                                <td class="px-4 py-3 text-xs font-semibold text-stone-800">
                                    {{ u.role?.name ?? 'Sin rol' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        @click="toggleStatus(u)"
                                        :disabled="u.id === currentAdminId"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold disabled:opacity-50 cursor-pointer"
                                        :class="u.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-700'"
                                    >
                                        {{ u.is_active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        @click="openEditModal(u)"
                                        class="px-3 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-semibold cursor-pointer"
                                    >
                                        Editar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Crear / Editar Usuario -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-stone-950/65 backdrop-blur-2xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-stone-200 max-w-md w-full overflow-hidden shadow-2xl">
                <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between">
                    <h2 class="font-serif text-lg font-bold">
                        {{ editingUser ? 'Editar usuario' : 'Nuevo usuario del sistema' }}
                    </h2>
                    <button type="button" @click="showModal = false" class="text-stone-300 hover:text-white text-sm cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="submitUser" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nombre completo *</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border-stone-300 text-sm" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Correo electrónico *</label>
                        <input v-model="form.email" type="email" required class="w-full rounded-xl border-stone-300 text-sm" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Rol en el almacén *</label>
                        <select v-model="form.role_id" required class="w-full rounded-xl border-stone-300 text-sm">
                            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                        </select>
                        <p v-if="form.errors.role_id" class="mt-1 text-xs text-rose-600">{{ form.errors.role_id }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">
                            {{ editingUser ? 'Nueva contraseña (dejar vacío para mantener)' : 'Contraseña *' }}
                        </label>
                        <input v-model="form.password" type="password" :required="!editingUser" class="w-full rounded-xl border-stone-300 text-sm" />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Confirmar contraseña</label>
                        <input v-model="form.password_confirmation" type="password" :required="!editingUser" class="w-full rounded-xl border-stone-300 text-sm" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-stone-700 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-stone-300 text-amber-600" />
                        <span>Usuario activo</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-100">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold cursor-pointer">
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 text-white text-xs font-bold cursor-pointer"
                        >
                            {{ form.processing ? 'Guardando...' : 'Guardar usuario' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>