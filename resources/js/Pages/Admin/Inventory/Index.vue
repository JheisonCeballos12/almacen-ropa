<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    movements: { type: Object, required: true },
    products: { type: Array, default: () => [] },
    lowStockProducts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const movementForm = useForm({
    product_id: props.products[0]?.id ?? '',
    movement_type: 'purchase_in',
    quantity: 1,
    reason: '',
});

const search = ref(props.filters.search ?? '');
const productId = ref(props.filters.product_id ?? '');
const movementType = ref(props.filters.movement_type ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');

const typeLabels = {
    initial: 'Stock inicial',
    purchase_in: 'Entrada / Compra',
    adjustment_in: 'Ajuste positivo (+)',
    adjustment_out: 'Ajuste negativo (-)',
    order_out: 'Salida por pedido',
    order_cancel_in: 'Devolución pedido cancelado',
    invoice_out: 'Salida por factura',
    invoice_annul_in: 'Reingreso factura anulada',
};

const submitMovement = () => {
    movementForm.post(route('admin.inventory.movements.store'), {
        preserveScroll: true,
        onSuccess: () => {
            movementForm.reset('quantity', 'reason');
            movementForm.quantity = 1;
        },
    });
};

const applyFilters = () => {
    router.get(
        route('admin.inventory.index'),
        {
            search: search.value,
            product_id: productId.value,
            movement_type: movementType.value,
            date_from: dateFrom.value,
            date_to: dateTo.value,
        },
        { preserveState: true, replace: true }
    );
};
</script>

<template>
    <Head title="Inventario y Movimientos" />

    <AdminLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Inventario y Kardex de Movimientos</h1>
        </template>

        <!-- Alertas de stock bajo o agotado -->
        <section v-if="lowStockProducts.length" class="bg-amber-50 border border-amber-200 rounded-xl p-4">
            <h2 class="text-sm font-bold text-amber-900 mb-2">
                Productos con stock bajo o agotado ({{ lowStockProducts.length }})
            </h2>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="item in lowStockProducts"
                    :key="item.id"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-white border border-amber-300 text-slate-800"
                >
                    <span>{{ item.internal_code }} - {{ item.name }}</span>
                    <strong :class="item.stock === 0 ? 'text-rose-600' : 'text-amber-700'">
                        ({{ item.stock }} / mín. {{ item.min_stock }})
                    </strong>
                </span>
            </div>
        </section>

        <!-- Registrar entrada o ajuste -->
        <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Registrar entrada o ajuste de inventario</h2>
                <p class="text-xs text-slate-500">
                    Cada movimiento queda registrado en el historial con saldo anterior, cambio y saldo nuevo.
                </p>
            </div>

            <form @submit.prevent="submitMovement" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Producto *</label>
                    <select
                        v-model="movementForm.product_id"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                    >
                        <option v-for="p in products" :key="p.id" :value="p.id">
                            {{ p.internal_code }} - {{ p.name }} (Stock: {{ p.stock }})
                        </option>
                    </select>
                    <p v-if="movementForm.errors.product_id" class="mt-1 text-xs text-rose-600">
                        {{ movementForm.errors.product_id }}
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tipo de movimiento *</label>
                    <select
                        v-model="movementForm.movement_type"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                    >
                        <option value="purchase_in">Entrada de mercancía / Compra (+)</option>
                        <option value="adjustment_in">Ajuste de inventario positivo (+)</option>
                        <option value="adjustment_out">Ajuste de inventario negativo (-)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Cantidad *</label>
                    <input
                        v-model="movementForm.quantity"
                        type="number"
                        min="1"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                    />
                    <p v-if="movementForm.errors.quantity" class="mt-1 text-xs text-rose-600">
                        {{ movementForm.errors.quantity }}
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Motivo / observación *</label>
                    <input
                        v-model="movementForm.reason"
                        type="text"
                        required
                        placeholder="Ej. Reposición proveedor, conteo físico..."
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                    />
                    <p v-if="movementForm.errors.reason" class="mt-1 text-xs text-rose-600">
                        {{ movementForm.errors.reason }}
                    </p>
                </div>

                <div class="md:col-span-4 flex justify-end">
                    <button
                        type="submit"
                        :disabled="movementForm.processing"
                        class="py-2 px-5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer"
                    >
                        {{ movementForm.processing ? 'Registrando...' : 'Registrar movimiento' }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Filtros del historial -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input
                v-model="search"
                @keyup.enter="applyFilters"
                type="text"
                placeholder="Buscar producto o motivo..."
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            />

            <select
                v-model="productId"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todos los productos</option>
                <option v-for="p in products" :key="p.id" :value="p.id">
                    {{ p.internal_code }} - {{ p.name }}
                </option>
            </select>

            <select
                v-model="movementType"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todos los tipos</option>
                <option value="initial">Stock inicial</option>
                <option value="purchase_in">Entrada / Compra</option>
                <option value="adjustment_in">Ajuste positivo (+)</option>
                <option value="adjustment_out">Ajuste negativo (-)</option>
                <option value="order_out">Salida por pedido</option>
                <option value="order_cancel_in">Devolución pedido cancelado</option>
                <option value="invoice_out">Salida por factura</option>
                <option value="invoice_annul_in">Reingreso factura anulada</option>
            </select>

            <input
                v-model="dateFrom"
                @change="applyFilters"
                type="date"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            />

            <div class="flex gap-2">
                <input
                    v-model="dateTo"
                    @change="applyFilters"
                    type="date"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />
                <button
                    type="button"
                    @click="applyFilters"
                    class="px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-semibold shrink-0 cursor-pointer"
                >
                    Filtrar
                </button>
            </div>
        </section>

        <!-- Tabla de movimientos -->
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3">Tipo</th>
                        <th class="px-4 py-3 text-center">Anterior</th>
                        <th class="px-4 py-3 text-center">Cambio</th>
                        <th class="px-4 py-3 text-center">Nuevo</th>
                        <th class="px-4 py-3">Motivo / Responsable</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="mov in movements.data" :key="mov.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                            {{ mov.created_at?.replace('T', ' ').substring(0, 16) }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ mov.product?.name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ mov.product?.internal_code }}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                {{ typeLabels[mov.movement_type] ?? mov.movement_type }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-slate-600">{{ mov.previous_stock }}</td>
                        <td class="px-4 py-3 text-center font-bold">
                            <span :class="mov.quantity_change >= 0 ? 'text-emerald-700' : 'text-rose-700'">
                                {{ mov.quantity_change > 0 ? `+${mov.quantity_change}` : mov.quantity_change }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-slate-900">{{ mov.new_stock }}</td>
                        <td class="px-4 py-3 text-xs">
                            <p class="text-slate-700">{{ mov.reason || '—' }}</p>
                            <p class="text-slate-400">Por: {{ mov.user?.name || 'Sistema' }}</p>
                        </td>
                    </tr>
                    <tr v-if="!movements.data.length">
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            No hay movimientos registrados con los filtros actuales.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </AdminLayout>
</template>