<script setup>
import { ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ProductForm from '@/Pages/Admin/Products/Form.vue';

const props = defineProps({
    products: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';

const codeSearch = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const status = ref(props.filters.status ?? '');

const showFormModal = ref(false);
const editingProduct = ref(null);
const viewingProduct = ref(null);

const applyFilters = () => {
    router.get(
        route('admin.products.index'),
        {
            search: codeSearch.value.trim(),
            category_id: categoryId.value,
            status: status.value,
        },
        { preserveState: true, replace: true }
    );
};

const clearFilters = () => {
    codeSearch.value = '';
    categoryId.value = '';
    status.value = '';
    applyFilters();
};

const openCreateModal = () => {
    editingProduct.value = null;
    showFormModal.value = true;
};

const openEditModal = (product) => {
    editingProduct.value = product;
    showFormModal.value = true;
};

const closeFormModal = () => {
    showFormModal.value = false;
    editingProduct.value = null;
};

const toggleStatus = (product) => {
    router.patch(route('admin.products.toggle-status', product.id), {}, { preserveScroll: true });
};

const formatMoney = (val) =>
    `${currency}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Almacén · Productos" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full">
                <div>
                    <h1 class="font-serif text-xl font-bold text-stone-900">Productos del Almacén</h1>
                    <p class="text-xs text-stone-500">
                        Consulta el detalle por código, edita prendas y crea nuevos artículos desde el modal.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal"
                    class="py-2.5 px-4 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                >
                    + Nuevo producto
                </button>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Barra de búsqueda por código y filtros -->
            <div class="bg-white rounded-2xl border border-stone-200/90 p-4 shadow-2xs space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-5">
                        <input
                            v-model="codeSearch"
                            @keyup.enter="applyFilters"
                            type="text"
                            placeholder="Buscar por código interno o de barras (Ej. CAM-001)..."
                            class="w-full rounded-xl border-stone-300 font-mono text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div class="md:col-span-3">
                        <select
                            v-model="categoryId"
                            @change="applyFilters"
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option value="">Todas las categorías</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <select
                            v-model="status"
                            @change="applyFilters"
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option value="">Todos los estados</option>
                            <option value="active">Activos</option>
                            <option value="inactive">Inactivos</option>
                            <option value="low_stock">Stock bajo</option>
                        </select>
                    </div>

                    <div class="md:col-span-2 flex gap-2">
                        <button
                            type="button"
                            @click="applyFilters"
                            class="flex-1 py-2 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-bold transition cursor-pointer"
                        >
                            Buscar código
                        </button>
                    </div>
                </div>

                <div v-if="codeSearch || categoryId || status" class="flex justify-end">
                    <button
                        type="button"
                        @click="clearFilters"
                        class="text-xs font-medium text-stone-500 hover:text-stone-900 underline cursor-pointer"
                    >
                        Limpiar filtros
                    </button>
                </div>
            </div>

            <!-- Tabla detallada con scroll propio sin mover toda la pantalla -->
            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                <div class="max-h-[34rem] overflow-auto [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar]:h-2 [&::-webkit-scrollbar-track]:bg-stone-100 [&::-webkit-scrollbar-thumb]:bg-stone-300 [&::-webkit-scrollbar-thumb]:rounded-full hover:[&::-webkit-scrollbar-thumb]:bg-stone-400">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="bg-stone-900 text-stone-200 text-[11px] uppercase tracking-wider sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3.5">Código</th>
                                <th class="px-4 py-3.5">Producto</th>
                                <th class="px-4 py-3.5">Categoría</th>
                                <th class="px-4 py-3.5">Talla / Color</th>
                                <th class="px-4 py-3.5 text-right">Costo / Venta</th>
                                <th class="px-4 py-3.5 text-center">Stock</th>
                                <th class="px-4 py-3.5 text-center">Estado</th>
                                <th class="px-4 py-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="product in products.data" :key="product.id" class="hover:bg-amber-50/30 transition">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-stone-800 whitespace-nowrap">
                                    <div>{{ product.internal_code }}</div>
                                    <div v-if="product.barcode" class="text-[11px] text-stone-400">{{ product.barcode }}</div>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3 min-w-[12rem]">
                                        <img
                                            v-if="product.main_image_url"
                                            :src="product.main_image_url"
                                            :alt="product.name"
                                            class="w-11 h-11 rounded-xl object-cover border border-stone-200 shrink-0"
                                        />
                                        <div
                                            v-else
                                            class="w-11 h-11 rounded-xl bg-stone-100 border border-stone-200 flex items-center justify-center text-[10px] text-stone-400 shrink-0"
                                        >
                                            Sin foto
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-stone-900 truncate">{{ product.name }}</p>
                                            <p class="text-[11px] text-stone-500 truncate">
                                                {{ product.brand || 'Sin marca' }} ·
                                                <span :class="product.is_published ? 'text-emerald-700 font-medium' : 'text-stone-400'">
                                                    {{ product.is_published ? 'En tienda' : 'Oculto' }}
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-xs font-medium text-stone-700 whitespace-nowrap">
                                    {{ product.category?.name ?? '—' }}
                                </td>

                                <td class="px-4 py-3 text-xs text-stone-600 whitespace-nowrap">
                                    <span class="font-semibold text-stone-800">{{ product.size || '—' }}</span>
                                    <span class="text-stone-400 mx-1">/</span>
                                    <span>{{ product.color || '—' }}</span>
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <p class="text-[11px] text-stone-400">C: {{ formatMoney(product.cost_price) }}</p>
                                    <p class="font-bold text-stone-900">V: {{ formatMoney(product.sale_price) }}</p>
                                </td>

                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span
                                        class="inline-block px-2.5 py-1 rounded-full text-xs font-bold"
                                        :class="product.is_low_stock
                                            ? 'bg-rose-100 text-rose-800'
                                            : 'bg-stone-100 text-stone-800'"
                                    >
                                        {{ product.stock }}
                                    </span>
                                    <span class="block text-[10px] text-stone-400 mt-0.5">Mín: {{ product.min_stock }}</span>
                                </td>

                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="toggleStatus(product)"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer"
                                        :class="product.is_active
                                            ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'
                                            : 'bg-stone-200 text-stone-700 hover:bg-stone-300'"
                                    >
                                        {{ product.is_active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="viewingProduct = product"
                                        class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-semibold transition cursor-pointer"
                                    >
                                        Detalle
                                    </button>
                                    <button
                                        type="button"
                                        @click="openEditModal(product)"
                                        class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-semibold transition cursor-pointer"
                                    >
                                        Editar
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!products.data?.length">
                                <td colspan="8" class="px-4 py-10 text-center text-xs text-stone-500">
                                    No se encontraron productos con el código o filtro indicado.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL EMERGENTE: CREAR / EDITAR PRODUCTO -->
        <div
            v-if="showFormModal"
            class="fixed inset-0 z-50 bg-stone-950/65 backdrop-blur-2xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl border border-stone-200 max-w-4xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-amber-400 font-bold">
                            Catálogo del Almacén
                        </p>
                        <h2 class="font-serif text-lg font-bold">
                            {{ editingProduct ? `Editar producto · ${editingProduct.internal_code}` : 'Registrar nuevo producto' }}
                        </h2>
                    </div>
                    <button
                        type="button"
                        @click="closeFormModal"
                        class="w-8 h-8 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-200 text-sm font-bold flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <div class="p-6 overflow-y-auto flex-1 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-thumb]:bg-stone-300 [&::-webkit-scrollbar-thumb]:rounded-full">
                    <ProductForm
                        :product="editingProduct"
                        :categories="categories"
                        :embedded="true"
                        @saved="closeFormModal"
                        @cancel="closeFormModal"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL EMERGENTE: DETALLE DE PRODUCTO -->
        <div
            v-if="viewingProduct"
            class="fixed inset-0 z-50 bg-stone-950/65 backdrop-blur-2xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl border border-stone-200 max-w-xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between border-b border-stone-100 pb-3">
                    <div>
                        <p class="font-mono text-xs font-bold text-amber-700">
                            Código: {{ viewingProduct.internal_code }}
                            <span v-if="viewingProduct.barcode" class="text-stone-400 ml-2">· Barras: {{ viewingProduct.barcode }}</span>
                        </p>
                        <h2 class="font-serif text-lg font-bold text-stone-900 mt-0.5">{{ viewingProduct.name }}</h2>
                    </div>
                    <button
                        type="button"
                        @click="viewingProduct = null"
                        class="px-2.5 py-1 rounded-lg text-xs text-stone-500 hover:bg-stone-100 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs bg-stone-50 p-4 rounded-xl border border-stone-200/80">
                    <div><span class="text-stone-400">Categoría:</span> <strong class="text-stone-800">{{ viewingProduct.category?.name ?? '—' }}</strong></div>
                    <div><span class="text-stone-400">Marca:</span> <strong class="text-stone-800">{{ viewingProduct.brand || '—' }}</strong></div>
                    <div><span class="text-stone-400">Talla / Color:</span> <strong class="text-stone-800">{{ viewingProduct.size || '—' }} / {{ viewingProduct.color || '—' }}</strong></div>
                    <div><span class="text-stone-400">Stock actual:</span> <strong class="text-stone-800">{{ viewingProduct.stock }} (Mín: {{ viewingProduct.min_stock }})</strong></div>
                    <div><span class="text-stone-400">Precio costo:</span> <strong class="text-stone-800">{{ formatMoney(viewingProduct.cost_price) }}</strong></div>
                    <div><span class="text-stone-400">Precio venta:</span> <strong class="text-emerald-700">{{ formatMoney(viewingProduct.sale_price) }}</strong></div>
                </div>

                <p v-if="viewingProduct.description" class="text-xs text-stone-600 leading-relaxed">
                    {{ viewingProduct.description }}
                </p>

                <div class="flex justify-end gap-2 pt-2 border-t border-stone-100">
                    <button
                        type="button"
                        @click="openEditModal(viewingProduct); viewingProduct = null"
                        class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-bold cursor-pointer"
                    >
                        Editar prenda
                    </button>
                    <button
                        type="button"
                        @click="viewingProduct = null"
                        class="px-4 py-2 rounded-xl bg-stone-900 text-white text-xs font-semibold cursor-pointer"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>