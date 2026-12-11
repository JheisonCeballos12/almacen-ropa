<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    products: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('admin.products.index'),
        {
            search: search.value,
            category_id: categoryId.value,
            status: status.value,
        },
        { preserveState: true, replace: true }
    );
};

const toggleStatus = (product) => {
    router.patch(route('admin.products.toggle-status', product.id), {}, { preserveScroll: true });
};

const deleteProduct = (product) => {
    if (!confirm(`¿Seguro que deseas eliminar el producto "${product.name}"?`)) return;
    router.delete(route('admin.products.destroy', product.id), { preserveScroll: true });
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Productos - Administración" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="text-xl font-semibold text-slate-900">Catálogo de Productos</h1>
                <Link
                    :href="route('admin.products.create')"
                    class="py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold"
                >
                    + Nuevo producto
                </Link>
            </div>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-3">
            <input
                v-model="search"
                @keyup.enter="applyFilters"
                type="text"
                placeholder="Buscar nombre, código, barras..."
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            />
            <select
                v-model="categoryId"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todas las categorías</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
            <select
                v-model="status"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todos los estados</option>
                <option value="active">Activos</option>
                <option value="inactive">Inactivos</option>
                <option value="low_stock">Stock bajo</option>
            </select>
            <button
                type="button"
                @click="applyFilters"
                class="py-2 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold cursor-pointer"
            >
                Buscar
            </button>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3">Talla / Color</th>
                        <th class="px-4 py-3 text-right">Costo / Venta</th>
                        <th class="px-4 py-3 text-center">Stock</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="product in products.data" :key="product.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3 flex items-center gap-3">
                            <img
                                v-if="product.main_image_url"
                                :src="product.main_image_url"
                                alt=""
                                class="w-11 h-11 rounded-lg object-cover border border-slate-200 shrink-0"
                            />
                            <div
                                v-else
                                class="w-11 h-11 rounded-lg bg-slate-100 flex items-center justify-center text-[11px] text-slate-400 shrink-0"
                            >
                                Sin foto
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 truncate">{{ product.name }}</p>
                                <p class="text-xs text-slate-500">Cód: {{ product.internal_code }}</p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ product.category?.name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ product.size || '—' }} / {{ product.color || '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <p class="text-xs text-slate-400">C: {{ formatMoney(product.cost_price) }}</p>
                            <p class="font-semibold text-slate-900">V: {{ formatMoney(product.sale_price) }}</p>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span
                                class="px-2.5 py-1 rounded-full text-xs font-bold"
                                :class="product.is_low_stock
                                    ? 'bg-rose-100 text-rose-800'
                                    : 'bg-slate-100 text-slate-800'"
                            >
                                {{ product.stock }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <button
                                type="button"
                                @click="toggleStatus(product)"
                                class="px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer"
                                :class="product.is_active
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-slate-200 text-slate-700'"
                            >
                                {{ product.is_active ? 'Activo' : 'Inactivo' }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <Link
                                :href="route('admin.products.edit', product.id)"
                                class="text-xs font-semibold text-amber-700 hover:underline"
                            >
                                Editar
                            </Link>
                            <button
                                type="button"
                                @click="deleteProduct(product)"
                                class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!products.data.length">
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            No hay productos registrados con los filtros seleccionados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>