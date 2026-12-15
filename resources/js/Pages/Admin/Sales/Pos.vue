<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    readyOrders: { type: Array, default: () => [] },
    customers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    storeSetting: { type: Object, default: null },
});

const page = usePage();
const currency = computed(() => props.storeSetting?.currency_symbol ?? page.props.storeSetting?.currency_symbol ?? '$');
const showReadyOrdersModal = ref(false);
const selectedProductId = ref('');

const posForm = useForm({
    order_id: null,
    customer_id: '',
    payment_method: 'cash',
    payment_reference: '',
    items: [],
});

const loadedOrderNumber = ref('');

const loadReadyOrder = (order) => {
    posForm.order_id = order.id;
    posForm.customer_id = String(order.customer_id);
    loadedOrderNumber.value = order.order_number;
    posForm.items = order.items.map((item) => ({
        product_id: item.product_id,
        name: item.product_name,
        code: item.product_code,
        unit_price: Number(item.unit_price),
        stock: item.product?.stock ?? 999,
        quantity: Number(item.quantity),
    }));
    showReadyOrdersModal.value = false;
};

const addProductToPos = () => {
    const prod = props.products.find((p) => String(p.id) === String(selectedProductId.value));
    if (!prod) return;

    const existing = posForm.items.find((i) => i.product_id === prod.id);
    if (existing) {
        if (existing.quantity < prod.stock) existing.quantity += 1;
    } else {
        posForm.items.push({
            product_id: prod.id,
            name: prod.name,
            code: prod.internal_code,
            unit_price: Number(prod.sale_price),
            stock: Number(prod.stock),
            quantity: 1,
        });
    }
    selectedProductId.value = '';
};

const removePosItem = (idx) => {
    posForm.items.splice(idx, 1);
};

const totalAmount = computed(() =>
    posForm.items.reduce((acc, item) => acc + Number(item.unit_price) * Number(item.quantity), 0)
);

const submitPosInvoice = () => {
    posForm.post(route('admin.sales.invoices.store'), {
        preserveScroll: true,
        onSuccess: () => {
            posForm.reset();
            loadedOrderNumber.value = '';
        },
    });
};

const formatMoney = (val) =>
    `${currency.value}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Panel POS - Facturación" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full pr-2">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">Panel POS · Facturación</h1>
                    <p class="text-xs text-slate-500">Carga un pedido alistado o factura directamente descontando inventario.</p>
                </div>

                <button
                    type="button"
                    @click="showReadyOrdersModal = true"
                    class="inline-flex items-center gap-2 py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold shadow-sm cursor-pointer"
                >
                    <span>Pedidos alistados ({{ readyOrders.length }})</span>
                </button>
            </div>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div v-if="loadedOrderNumber" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900 flex justify-between">
                    <span>Facturando pedido alistado: {{ loadedOrderNumber }}</span>
                    <button type="button" @click="posForm.reset(); loadedOrderNumber = ''" class="underline cursor-pointer">Limpiar</button>
                </div>

                <div class="flex gap-2">
                    <select v-model="selectedProductId" class="flex-1 rounded-lg border-slate-300 text-sm">
                        <option value="">Agregar prenda manualmente al POS...</option>
                        <option v-for="prod in products" :key="prod.id" :value="String(prod.id)">
                            {{ prod.internal_code }} - {{ prod.name }} (Stock: {{ prod.stock }}) · {{ formatMoney(prod.sale_price) }}
                        </option>
                    </select>
                    <button type="button" @click="addProductToPos" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                        + Añadir
                    </button>
                </div>

                <p v-if="posForm.errors.items" class="text-xs text-rose-600 font-medium">{{ posForm.errors.items }}</p>

                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Prenda</th>
                            <th class="px-3 py-2 text-center">Cant.</th>
                            <th class="px-3 py-2 text-right">Precio</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(item, idx) in posForm.items" :key="idx">
                            <td class="px-3 py-2.5">
                                <p class="font-semibold text-slate-900">{{ item.name }}</p>
                                <p class="text-[11px] text-slate-400">Stock disponible: {{ item.stock }}</p>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input v-model.number="item.quantity" type="number" min="1" :max="item.stock" class="w-16 rounded border-slate-300 text-xs text-center" />
                            </td>
                            <td class="px-3 py-2.5 text-right">{{ formatMoney(item.unit_price) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold">{{ formatMoney(item.unit_price * item.quantity) }}</td>
                            <td class="px-3 py-2.5 text-right">
                                <button type="button" @click="removePosItem(idx)" class="text-xs text-rose-600 hover:underline cursor-pointer">Quitar</button>
                            </td>
                        </tr>
                        <tr v-if="!posForm.items.length">
                            <td colspan="5" class="px-3 py-8 text-center text-xs text-slate-400">
                                Selecciona un pedido alistado o agrega prendas para facturar.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <form @submit.prevent="submitPosInvoice" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4 h-fit">
                <h2 class="text-base font-bold text-slate-900">Datos de Facturación</h2>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cliente *</label>
                    <select v-model="posForm.customer_id" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Selecciona cliente...</option>
                        <option v-for="c in customers" :key="c.id" :value="String(c.id)">
                            {{ c.full_name }} ({{ c.document_number }})
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Medio de pago *</label>
                    <select v-model="posForm.payment_method" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="cash">Efectivo</option>
                        <option value="transfer">Transferencia / Nequi / Daviplata</option>
                        <option value="card">Tarjeta</option>
                        <option value="other">Otro</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Referencia (opcional)</label>
                    <input v-model="posForm.payment_reference" type="text" class="w-full rounded-lg border-slate-300 text-sm" />
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-between text-base font-bold text-slate-900">
                    <span>Total a facturar</span>
                    <span>{{ formatMoney(totalAmount) }}</span>
                </div>

                <button
                    type="submit"
                    :disabled="posForm.processing || !posForm.items.length || !posForm.customer_id"
                    class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-sm font-semibold cursor-pointer"
                >
                    {{ posForm.processing ? 'Emitiendo factura...' : 'Emitir Factura y Descontar Stock' }}
                </button>
            </form>
        </div>

        <!-- Modal Pedidos Alistados -->
        <div v-if="showReadyOrdersModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900">Pedidos Alistados Listos para Facturar</h2>
                    <button type="button" @click="showReadyOrdersModal = false" class="text-xs text-slate-500 cursor-pointer">✕</button>
                </div>

                <div v-if="readyOrders.length" class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    <div v-for="ord in readyOrders" :key="ord.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ ord.order_number }} · {{ ord.customer?.full_name }}</p>
                            <p class="text-xs text-slate-500">{{ ord.items?.length ?? 0 }} ítem(s) · Total: {{ formatMoney(ord.total) }}</p>
                        </div>
                        <button
                            type="button"
                            @click="loadReadyOrder(ord)"
                            class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer"
                        >
                            Cargar al POS
                        </button>
                    </div>
                </div>
                <p v-else class="text-xs text-slate-400 text-center py-6">No hay pedidos alistados pendientes de facturar.</p>
            </div>
        </div>
    </AdminLayout>
</template>