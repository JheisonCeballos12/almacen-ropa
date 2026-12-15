<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ToastNotification from '@/Components/ToastNotification.vue';

const props = defineProps({
    products: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const toast = ref(null);

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const stockFilter = ref(props.filters.stock_status ?? 'all');
const showAdjustModal = ref(false);

const adjustForm = useForm({
    product_id: props.products[0]?.id ?? '',
    movement_type: 'adjustment_in',
    quantity: 1,
    voucher_number: '',
    reason: '',
});

const openAdjustModal = (product = null) => {
    adjustForm.reset();
    adjustForm.clearErrors();
    adjustForm.product_id = product?.id ?? (props.products[0]?.id ?? '');
    adjustForm.movement_type = 'adjustment_in';
    adjustForm.quantity = 1;
    adjustForm.voucher_number = '';
    adjustForm.reason = '';
    showAdjustModal.value = true;
};

const submitAdjustment = () => {
    adjustForm.post(route('admin.inventory.adjustments.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showAdjustModal.value = false;
            adjustForm.reset('quantity', 'voucher_number', 'reason');
            adjustForm.quantity = 1;
            toast.value = {
                type: 'success',
                message: 'Ajuste de inventario guardado con comprobante y reflejado en el stock.',
            };
        },
        onError: () => {
            toast.value = {
                type: 'error',
                message: 'Revisa la cantidad, el comprobante y el motivo del ajuste.',
            };
        },
    });
};

const filteredProducts = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.products.filter((p) => {
        const matchesQuery =
            !q ||
            String(p.name || '').toLowerCase().includes(q) ||
            String(p.internal_code || '').toLowerCase().includes(q) ||
            String(p.barcode || '').toLowerCase().includes(q);

        const matchesCategory =
            !categoryId.value || String(p.category_id) === String(categoryId.value);

        const stock = Number(p.stock ?? 0);
        const minStock = Number(p.min_stock ?? 5);

        let matchesStock = true;
        if (stockFilter.value === 'missing') matchesStock = stock <= 0;
        else if (stockFilter.value === 'low') matchesStock = stock > 0 && stock <= minStock;
        else if (stockFilter.value === 'ok') matchesStock = stock > minStock;

        return matchesQuery && matchesCategory && matchesStock;
    });
});

const stats = computed(() => {
    let missing = 0;
    let low = 0;
    let units = 0;

    for (const p of props.products) {
        const stock = Number(p.stock ?? 0);
        const minStock = Number(p.min_stock ?? 5);
        units += stock;
        if (stock <= 0) missing++;
        else if (stock <= minStock) low++;
    }

    return {
        total: props.products.length,
        units,
        missing,
        low,
    };
});

const getStockBadge = (product) => {
    const stock = Number(product.stock ?? 0);
    const minStock = Number(product.min_stock ?? 5);

    if (stock <= 0) {
        return {
            label: 'Faltantes / Agotado',
            badgeCls: 'bg-rose-100 text-rose-800 border-rose-200',
            numCls: 'text-rose-700',
        };
    }
    if (stock <= minStock) {
        return {
            label: 'Pocas unidades',
            badgeCls: 'bg-amber-100 text-amber-900 border-amber-200',
            numCls: 'text-amber-700',
        };
    }
    return {
        label: 'Stock disponible',
        badgeCls: 'bg-emerald-100 text-emerald-800 border-emerald-200',
        numCls: 'text-stone-900',
    };
};
</script>

<template>
    <Head title="Inventario · Cantidades Actuales" />

    <AdminLayout>
        <ToastNotification :custom-toast="toast" @close="toast = null" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full">
                <div>
                    <h1 class="font-serif text-xl font-bold text-stone-900">Inventario</h1>
                    <p class="text-xs text-stone-500">
                        Cantidades actuales por prenda, alertas de faltantes o pocas unidades y ajustes con comprobante.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openAdjustModal()"
                        class="py-2 px-3.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-800 text-xs font-semibold transition cursor-pointer"
                    >
                        ± Ajustar cantidad
                    </button>

                    <Link
                        :href="route('admin.inventory.kardex')"
                        class="py-2 px-4 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 text-white text-xs font-bold transition"
                    >
                        Ver Kardex →
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Resumen rápido -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="bg-white rounded-2xl border border-stone-200/90 p-4 shadow-2xs">
                    <p class="text-xs text-stone-500 font-medium">Referencias</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1">{{ stats.total }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-stone-200/90 p-4 shadow-2xs">
                    <p class="text-xs text-stone-500 font-medium">Cantidad total</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1">{{ stats.units }}</p>
                </div>
                <div class="bg-amber-50/60 rounded-2xl border border-amber-200 p-4 shadow-2xs">
                    <p class="text-xs text-amber-800 font-semibold">Pocas unidades</p>
                    <p class="text-2xl font-bold text-amber-700 mt-1">{{ stats.low }}</p>
                </div>
                <div class="bg-rose-50/60 rounded-2xl border border-rose-200 p-4 shadow-2xs">
                    <p class="text-xs text-rose-800 font-semibold">Faltantes</p>
                    <p class="text-2xl font-bold text-rose-700 mt-1">{{ stats.missing }}</p>
                </div>
            </div>

            <!-- Buscador y filtros de existencias -->
            <div class="bg-white rounded-2xl border border-stone-200/90 p-4 shadow-2xs grid grid-cols-1 md:grid-cols-12 gap-3">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Buscar producto por nombre o código..."
                    class="md:col-span-5 rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />

                <select
                    v-model="categoryId"
                    class="md:col-span-4 rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                >
                    <option value="">Todas las categorías</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                    </option>
                </select>

                <select
                    v-model="stockFilter"
                    class="md:col-span-3 rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                >
                    <option value="all">Todas las cantidades</option>
                    <option value="missing">Faltantes / Agotado</option>
                    <option value="low">Pocas unidades</option>
                    <option value="ok">Stock disponible</option>
                </select>
            </div>

            <!-- Tabla enfocada únicamente en cantidad actual -->
            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                <div class="max-h-[34rem] overflow-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="bg-stone-900 text-stone-200 text-[11px] uppercase tracking-wider sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3.5">Código</th>
                                <th class="px-4 py-3.5">Producto</th>
                                <th class="px-4 py-3.5">Talla / Color</th>
                                <th class="px-4 py-3.5 text-center">Cantidad actual</th>
                                <th class="px-4 py-3.5 text-center">Estado stock</th>
                                <th class="px-4 py-3.5 text-right">Ajuste</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="product in filteredProducts" :key="product.id" class="hover:bg-stone-50/80 transition">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-stone-700 whitespace-nowrap">
                                    {{ product.internal_code }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-stone-900">{{ product.name }}</p>
                                    <p class="text-[11px] text-stone-400">{{ product.category?.name ?? 'Sin categoría' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-600 whitespace-nowrap">
                                    {{ product.size || '—' }} / {{ product.color || '—' }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="text-base font-extrabold" :class="getStockBadge(product).numCls">
                                        {{ product.stock }}
                                    </span>
                                    <span class="block text-[10px] text-stone-400">Mín: {{ product.min_stock ?? 5 }}</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border"
                                        :class="getStockBadge(product).badgeCls"
                                    >
                                        {{ getStockBadge(product).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openAdjustModal(product)"
                                        class="px-3 py-1 rounded-lg bg-stone-100 hover:bg-amber-100 hover:text-amber-950 text-stone-700 text-xs font-semibold transition cursor-pointer"
                                    >
                                        Ajustar
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!filteredProducts.length">
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-stone-400">
                                    No hay productos que coincidan con el filtro seleccionado.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL: AJUSTAR CANTIDAD (SOLO INGRESAR O RESTAR CON COMPROBANTE) -->
        <div
            v-if="showAdjustModal"
            class="fixed inset-0 z-50 bg-stone-950/60 backdrop-blur-2xs flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-2xl border border-stone-200 max-w-lg w-full overflow-hidden shadow-2xl">
                <div class="px-6 py-4 bg-stone-950 text-white flex items-center justify-between">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-amber-400 font-bold">Inventario</p>
                        <h2 class="font-serif text-lg font-bold">Ajustar cantidad de inventario</h2>
                    </div>
                    <button type="button" @click="showAdjustModal = false" class="text-stone-300 hover:text-white text-sm cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitAdjustment" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Producto *</label>
                        <select
                            v-model="adjustForm.product_id"
                            required
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option v-for="p in products" :key="p.id" :value="p.id">
                                {{ p.internal_code }} - {{ p.name }} (Actual: {{ p.stock }})
                            </option>
                        </select>
                        <p v-if="adjustForm.errors.product_id" class="mt-1 text-xs text-rose-600">{{ adjustForm.errors.product_id }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Tipo de ajuste *</label>
                            <select
                                v-model="adjustForm.movement_type"
                                required
                                class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            >
                                <option value="adjustment_in">Ingresar cantidad (+)</option>
                                <option value="adjustment_out">Restar cantidad (-)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Cantidad *</label>
                            <input
                                v-model.number="adjustForm.quantity"
                                type="number"
                                min="1"
                                required
                                class="w-full rounded-xl border-stone-300 text-sm font-bold focus:border-amber-500 focus:ring-amber-500"
                            />
                            <p v-if="adjustForm.errors.quantity" class="mt-1 text-xs text-rose-600">{{ adjustForm.errors.quantity }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">N° comprobante de ajuste *</label>
                        <input
                            v-model="adjustForm.voucher_number"
                            type="text"
                            required
                            placeholder="Ej. AJ-001"
                            class="w-full rounded-xl border-stone-300 text-sm font-mono focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="adjustForm.errors.voucher_number" class="mt-1 text-xs text-rose-600">{{ adjustForm.errors.voucher_number }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Motivo *</label>
                        <input
                            v-model="adjustForm.reason"
                            type="text"
                            required
                            placeholder="Ej. Conteo físico, prenda averiada..."
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="adjustForm.errors.reason" class="mt-1 text-xs text-rose-600">{{ adjustForm.errors.reason }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-stone-100">
                        <button
                            type="button"
                            @click="showAdjustModal = false"
                            class="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="adjustForm.processing"
                            class="px-5 py-2 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 disabled:opacity-40 text-white text-xs font-bold transition cursor-pointer"
                        >
                            {{ adjustForm.processing ? 'Guardando...' : 'Guardar ajuste' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>