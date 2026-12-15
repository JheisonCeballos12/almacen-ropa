<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    customers: { type: Object, required: true },
    stats: { type: Object, default: () => ({ total: 0, active: 0, inactive: 0 }) },
    filters: { type: Object, default: () => ({ search: '', status: '' }) },
});

const showCreateModal = ref(false);
const showEditModal = ref(false);
const editingCustomer = ref(null);

const filterForm = useForm({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
});

const createForm = useForm({
    full_name: '',
    document_type: 'CC',
    document_number: '',
    username: '',
    email: '',
    password: '',
    phone: '',
    address: '',
    city: '',
    is_active: true,
});

const editForm = useForm({
    full_name: '',
    document_type: 'CC',
    document_number: '',
    username: '',
    email: '',
    password: '',
    phone: '',
    address: '',
    city: '',
    is_active: true,
});

const applyFilters = () => {
    filterForm.get(route('admin.customers.index'), {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.status = '';
    applyFilters();
};

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.document_type = 'CC';
    createForm.is_active = true;
    showCreateModal.value = true;
};

const submitCreate = () => {
    createForm.post(route('admin.customers.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const openEditModal = (customer) => {
    editingCustomer.value = customer;
    editForm.clearErrors();
    editForm.full_name = customer.full_name ?? '';
    editForm.document_type = customer.document_type ?? 'CC';
    editForm.document_number = customer.document_number ?? '';
    editForm.username = customer.username ?? '';
    editForm.email = customer.email ?? '';
    editForm.password = '';
    editForm.phone = customer.phone ?? '';
    editForm.address = customer.address ?? '';
    editForm.city = customer.city ?? '';
    editForm.is_active = Boolean(customer.is_active);
    showEditModal.value = true;
};

const submitEdit = () => {
    if (!editingCustomer.value) return;

    editForm.patch(route('admin.customers.update', editingCustomer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
            editingCustomer.value = null;
            editForm.reset('password');
        },
    });
};

const toggleStatus = (customer) => {
    router.patch(route('admin.customers.toggle-status', customer.id), {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Clientes" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full pr-2">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">Clientes</h1>
                    <p class="text-xs text-slate-500">
                        Listado de clientes registrados en la tienda virtual y creados desde administración.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-sm transition cursor-pointer"
                >
                    <span>+ Crear cliente</span>
                </button>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Tarjetas de resumen -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Total clientes</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ stats.total }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-emerald-700">Activos</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ stats.active }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-rose-600">Inactivos</p>
                    <p class="text-2xl font-bold text-rose-600 mt-1">{{ stats.inactive }}</p>
                </div>
            </div>

            <!-- Buscador, filtro y tabla -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <input
                        v-model="filterForm.search"
                        type="text"
                        placeholder="Buscar por nombre, documento, correo, usuario, teléfono o ciudad..."
                        class="md:col-span-7 rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900"
                    />
                    <select
                        v-model="filterForm.status"
                        class="md:col-span-3 rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900"
                    >
                        <option value="">Todos los estados</option>
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                    </select>
                    <div class="md:col-span-2 flex gap-2">
                        <button
                            type="submit"
                            class="flex-1 py-2 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                        >
                            Buscar
                        </button>
                        <button
                            v-if="filterForm.search || filterForm.status"
                            type="button"
                            @click="clearFilters"
                            class="py-2 px-3 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Limpiar
                        </button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-3">Cliente</th>
                                <th class="px-3 py-3">Documento</th>
                                <th class="px-3 py-3">Correo y teléfono</th>
                                <th class="px-3 py-3">Ciudad y dirección</th>
                                <th class="px-3 py-3">Estado</th>
                                <th class="px-3 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="cust in customers.data" :key="cust.id" class="hover:bg-slate-50/70 transition">
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ cust.full_name }}</p>
                                    <p v-if="cust.username" class="text-[11px] text-slate-400">@{{ cust.username }}</p>
                                </td>
                                <td class="px-3 py-3 text-xs font-medium text-slate-700">
                                    {{ cust.document_type }} {{ cust.document_number }}
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    <p>{{ cust.email }}</p>
                                    <p class="text-slate-400">{{ cust.phone }}</p>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    <p class="font-medium text-slate-700">{{ cust.city }}</p>
                                    <p class="text-slate-400">{{ cust.address }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                        :class="cust.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                    >
                                        {{ cust.is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(cust)"
                                        class="px-2.5 py-1 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold cursor-pointer"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleStatus(cust)"
                                        class="px-2.5 py-1 rounded-md border text-xs font-medium cursor-pointer"
                                        :class="cust.is_active
                                            ? 'border-rose-200 text-rose-700 hover:bg-rose-50'
                                            : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'"
                                    >
                                        {{ cust.is_active ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!customers.data?.length">
                                <td colspan="6" class="px-3 py-8 text-center text-xs text-slate-400">
                                    No hay clientes registrados todavía.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div v-if="customers.links?.length > 3" class="flex flex-wrap justify-end gap-1 pt-2 border-t border-slate-100">
                    <Link
                        v-for="(link, idx) in customers.links"
                        :key="idx"
                        :href="link.url || '#'"
                        v-html="link.label"
                        class="px-3 py-1 rounded-lg text-xs border"
                        :class="[
                            link.active ? 'bg-slate-900 text-white border-slate-900 font-semibold' : 'bg-white text-slate-600 border-slate-200',
                            !link.url ? 'opacity-40 pointer-events-none' : 'hover:bg-slate-50',
                        ]"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL CREAR CLIENTE -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-5 my-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Crear Nuevo Cliente</h2>
                        <p class="text-xs text-slate-500">Completa los datos para registrar el cliente en el sistema.</p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateModal = false"
                        class="px-2.5 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                            <input v-model="createForm.full_name" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.full_name" class="mt-1 text-xs text-rose-600">{{ createForm.errors.full_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de documento *</label>
                            <select v-model="createForm.document_type" required class="w-full rounded-lg border-slate-300 text-sm">
                                <option value="CC">Cédula de Ciudadanía (CC)</option>
                                <option value="CE">Cédula de Extranjería (CE)</option>
                                <option value="NIT">NIT</option>
                                <option value="TI">Tarjeta de Identidad (TI)</option>
                                <option value="PAS">Pasaporte (PAS)</option>
                            </select>
                            <p v-if="createForm.errors.document_type" class="mt-1 text-xs text-rose-600">{{ createForm.errors.document_type }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Número de documento *</label>
                            <input v-model="createForm.document_number" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.document_number" class="mt-1 text-xs text-rose-600">{{ createForm.errors.document_number }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Correo electrónico *</label>
                            <input v-model="createForm.email" type="email" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.email" class="mt-1 text-xs text-rose-600">{{ createForm.errors.email }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Usuario (opcional)</label>
                            <input v-model="createForm.username" type="text" class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.username" class="mt-1 text-xs text-rose-600">{{ createForm.errors.username }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Contraseña *</label>
                            <input v-model="createForm.password" type="password" required minlength="6" class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.password" class="mt-1 text-xs text-rose-600">{{ createForm.errors.password }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Teléfono *</label>
                            <input v-model="createForm.phone" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.phone" class="mt-1 text-xs text-rose-600">{{ createForm.errors.phone }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad *</label>
                            <input v-model="createForm.city" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.city" class="mt-1 text-xs text-rose-600">{{ createForm.errors.city }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dirección *</label>
                            <input v-model="createForm.address" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="createForm.errors.address" class="mt-1 text-xs text-rose-600">{{ createForm.errors.address }}</p>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                        <input v-model="createForm.is_active" type="checkbox" class="rounded border-slate-300 text-slate-900" />
                        <span>Cliente activo</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="py-2 px-4 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="py-2 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ createForm.processing ? 'Guardando...' : 'Guardar cliente' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDITAR CLIENTE -->
        <div
            v-if="showEditModal && editingCustomer"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-5 my-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Editar Cliente</h2>
                        <p class="text-xs text-slate-500">Modifica los datos de {{ editingCustomer.full_name }}.</p>
                    </div>
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="px-2.5 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                            <input v-model="editForm.full_name" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.full_name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.full_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de documento *</label>
                            <select v-model="editForm.document_type" required class="w-full rounded-lg border-slate-300 text-sm">
                                <option value="CC">Cédula de Ciudadanía (CC)</option>
                                <option value="CE">Cédula de Extranjería (CE)</option>
                                <option value="NIT">NIT</option>
                                <option value="TI">Tarjeta de Identidad (TI)</option>
                                <option value="PAS">Pasaporte (PAS)</option>
                            </select>
                            <p v-if="editForm.errors.document_type" class="mt-1 text-xs text-rose-600">{{ editForm.errors.document_type }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Número de documento *</label>
                            <input v-model="editForm.document_number" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.document_number" class="mt-1 text-xs text-rose-600">{{ editForm.errors.document_number }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Correo electrónico *</label>
                            <input v-model="editForm.email" type="email" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.email" class="mt-1 text-xs text-rose-600">{{ editForm.errors.email }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Usuario (opcional)</label>
                            <input v-model="editForm.username" type="text" class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.username" class="mt-1 text-xs text-rose-600">{{ editForm.errors.username }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nueva contraseña (opcional)</label>
                            <input
                                v-model="editForm.password"
                                type="password"
                                minlength="6"
                                placeholder="Dejar vacío para mantener la actual"
                                class="w-full rounded-lg border-slate-300 text-sm"
                            />
                            <p v-if="editForm.errors.password" class="mt-1 text-xs text-rose-600">{{ editForm.errors.password }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Teléfono *</label>
                            <input v-model="editForm.phone" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.phone" class="mt-1 text-xs text-rose-600">{{ editForm.errors.phone }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad *</label>
                            <input v-model="editForm.city" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.city" class="mt-1 text-xs text-rose-600">{{ editForm.errors.city }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dirección *</label>
                            <input v-model="editForm.address" type="text" required class="w-full rounded-lg border-slate-300 text-sm" />
                            <p v-if="editForm.errors.address" class="mt-1 text-xs text-rose-600">{{ editForm.errors.address }}</p>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                        <input v-model="editForm.is_active" type="checkbox" class="rounded border-slate-300 text-slate-900" />
                        <span>Cliente activo</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="py-2 px-4 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="py-2 px-5 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-50 text-slate-950 text-xs font-semibold cursor-pointer"
                        >
                            {{ editForm.processing ? 'Actualizando...' : 'Guardar cambios' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>