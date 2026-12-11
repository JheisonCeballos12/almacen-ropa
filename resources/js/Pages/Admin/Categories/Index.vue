<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    categories: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('admin.categories.index'),
        { search: search.value, status: status.value },
        { preserveState: true, replace: true }
    );
};

const toggleStatus = (category) => {
    router.patch(route('admin.categories.toggle-status', category.id), {}, { preserveScroll: true });
};

const deleteCategory = (category) => {
    if (!confirm(`¿Seguro que deseas eliminar la categoría "${category.name}"?`)) return;
    router.delete(route('admin.categories.destroy', category.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Categorías - Administración" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="text-xl font-semibold text-slate-900">Categorías de Ropa</h1>
                <Link
                    :href="route('admin.categories.create')"
                    class="py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold"
                >
                    + Nueva categoría
                </Link>
            </div>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
            <input
                v-model="search"
                @keyup.enter="applyFilters"
                type="text"
                placeholder="Buscar categoría por nombre o descripción..."
                class="flex-1 rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            />
            <select
                v-model="status"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todos los estados</option>
                <option value="active">Activas</option>
                <option value="inactive">Inactivas</option>
            </select>
            <button
                type="button"
                @click="applyFilters"
                class="py-2 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold cursor-pointer"
            >
                Filtrar
            </button>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Descripción</th>
                        <th class="px-4 py-3 text-center">Productos</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="category in categories.data" :key="category.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3 flex items-center gap-3">
                            <img
                                v-if="category.image_url"
                                :src="category.image_url"
                                alt=""
                                class="w-10 h-10 rounded-lg object-cover border border-slate-200"
                            />
                            <div
                                v-else
                                class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-xs text-slate-400"
                            >
                                N/A
                            </div>
                            <span class="font-semibold text-slate-900">{{ category.name }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 max-w-xs truncate">
                            {{ category.description || '—' }}
                        </td>
                        <td class="px-4 py-3 text-center font-medium">
                            {{ category.products_count }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <button
                                type="button"
                                @click="toggleStatus(category)"
                                class="px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer"
                                :class="category.is_active
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-slate-200 text-slate-700'"
                            >
                                {{ category.is_active ? 'Activa' : 'Inactiva' }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <Link
                                :href="route('admin.categories.edit', category.id)"
                                class="text-xs font-semibold text-amber-700 hover:underline"
                            >
                                Editar
                            </Link>
                            <button
                                type="button"
                                @click="deleteCategory(category)"
                                class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!categories.data.length">
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            No hay categorías registradas todavía.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>