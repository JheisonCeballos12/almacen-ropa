<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    pendingOrders: { type: Array, default: () => [] },
    customers: { type: Array, default: () => [] },
    stats: {
        type: Object,
        default: () => ({ pending_count: 0, invoiced_count: 0, invoiced_total: 0 }),
    },
    storeSetting: { type: Object, default: null },
    filters: {
        type: Object,
        default: () => ({ search: '', customer_id: '', status: 'all' }),
    },
});

const page = usePage();
const currency = computed(
    () => props.storeSetting?.currency_symbol ?? page.props.storeSetting?.currency_symbol ?? '$'
);

const showInvoiceModal = ref(false);
const selectedOrderToInvoice = ref(null);
const previewOrder = ref(null);

const filterForm = useForm({
    search: props.filters.search ?? '',
    customer_id: props.filters.customer_id ?? '',
    status: props.filters.status ?? 'all',
});

const invoiceForm = useForm({
    record_payment: true,
    payment_method: 'cash',
    payment_reference: '',
    notes: '',
});

const selectedPickerOrderId = ref('');

const applyFilters = () => {
    filterForm.get(route('admin.sales.index'), {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    filterForm.search = '';
    filterForm.customer_id = '';
    filterForm.status = 'all';
    applyFilters();
};

const openInvoiceModal = (order = null) => {
    invoiceForm.reset();
    invoiceForm.clearErrors();
    invoiceForm.record_payment = true;
    invoiceForm.payment_method = 'cash';

    if (order) {
        selectedOrderToInvoice.value = order;
        selectedPickerOrderId.value = String(order.id);
    } else {
        const firstId = props.pendingOrders[0]?.id ? String(props.pendingOrders[0].id) : '';
        selectedPickerOrderId.value = firstId;
        selectedOrderToInvoice.value =
            props.pendingOrders.find((o) => String(o.id) === firstId) ?? null;
    }

    showInvoiceModal.value = true;
};

const onPickerChange = () => {
    selectedOrderToInvoice.value =
        props.pendingOrders.find((o) => String(o.id) === String(selectedPickerOrderId.value)) ?? null;
};

const submitInvoice = () => {
    const target =
        selectedOrderToInvoice.value ??
        props.pendingOrders.find((o) => String(o.id) === String(selectedPickerOrderId.value));

    if (!target) return;

    invoiceForm.post(route('admin.sales.orders.invoice', target.id), {
        preserveScroll: true,
        onSuccess: () => {
            showInvoiceModal.value = false;
            selectedOrderToInvoice.value = null;
            selectedPickerOrderId.value = '';
            invoiceForm.reset();
        },
    });
};

const formatMoney = (val) =>
    `${currency.value}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;

const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    return String(dateStr).replace('T', ' ').substring(0, 16);
};

const statusBadge = (status) => {
    if (status === 'invoiced') {
        return { label: 'Facturado', cls: 'bg-emerald-100 text-emerald-800' };
    }
    if (status === 'cancelled') {
        return { label: 'Cancelado', cls: 'bg-rose-100 text-rose-800' };
    }
    return { label: 'Pendiente de facturar', cls: 'bg-amber-100 text-amber-800' };
};
</script>

<template>
    <Head title="Panel de venta - Facturación y Comprobantes" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full pr-2">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">Panel de venta</h1>
                    <p class="text-xs text-slate-500">
                        Escoge pedidos para pasarlos a estado facturado y consulta los comprobantes por cliente.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openInvoiceModal(null)"
                    :disabled="!pendingOrders.length"
                    class="inline-flex items-center gap-2 py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-xs font-semibold shadow-sm transition cursor-pointer"
                >
                    <span>+ Facturar pedido</span>
                </button>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Indicadores -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-amber-700">Pedidos por facturar</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ stats.pending_count }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-emerald-700">Comprobantes facturados</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ stats.invoiced_count }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Total facturado</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ formatMoney(stats.invoiced_total) }}</p>
                </div>
            </div>

            <p
                v-if="invoiceForm.errors.order"
                class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700"
            >
                {{ invoiceForm.errors.order }}
            </p>

            <!-- Filtros (incluye filtro por cliente) y tabla de pedidos/comprobantes -->
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <input
                        v-model="filterForm.search"
                        type="text"
                        placeholder="Buscar por # pedido, # factura o nombre del cliente..."
                        class="md:col-span-5 rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900"
                    />

                    <select
                        v-model="filterForm.customer_id"
                        class="md:col-span-4 rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900"
                    >
                        <option value="">Todos los clientes</option>
                        <option v-for="cust in customers" :key="cust.id" :value="String(cust.id)">
                            {{ cust.full_name }} ({{ cust.document_type }} {{ cust.document_number }})
                        </option>
                    </select>

                    <select
                        v-model="filterForm.status"
                        class="md:col-span-2 rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900"
                    >
                        <option value="all">Todos</option>
                        <option value="pending">Pendientes</option>
                        <option value="invoiced">Facturados</option>
                        <option value="cancelled">Cancelados</option>
                    </select>

                    <div class="md:col-span-1 flex gap-1">
                        <button
                            type="submit"
                            class="w-full py-2 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                        >
                            Ir
                        </button>
                    </div>
                </form>

                <div v-if="filterForm.search || filterForm.customer_id || filterForm.status !== 'all'" class="flex justify-end">
                    <button
                        type="button"
                        @click="clearFilters"
                        class="text-xs text-slate-500 hover:text-slate-900 underline cursor-pointer"
                    >
                        Limpiar filtros
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-3">Pedido / Comprobante</th>
                                <th class="px-3 py-3">Cliente</th>
                                <th class="px-3 py-3">Fecha</th>
                                <th class="px-3 py-3">Estado</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="ord in orders.data" :key="ord.id" class="hover:bg-slate-50/70 transition">
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ ord.order_number }}</p>
                                    <p v-if="ord.invoice?.invoice_number" class="text-xs font-semibold text-emerald-700">
                                        Factura: {{ ord.invoice.invoice_number }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-700">
                                    <p class="font-semibold text-slate-900">{{ ord.customer?.full_name }}</p>
                                    <p class="text-slate-400">
                                        {{ ord.customer?.document_type }} {{ ord.customer?.document_number }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    {{ formatDate(ord.ordered_at) }}
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                        :class="statusBadge(ord.status).cls"
                                    >
                                        {{ statusBadge(ord.status).label }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right font-bold text-slate-900">
                                    {{ formatMoney(ord.total) }}
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="previewOrder = ord"
                                        class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium cursor-pointer"
                                    >
                                        Comprobante
                                    </button>
                                    <button
                                        v-if="ord.status !== 'invoiced' && ord.status !== 'cancelled'"
                                        type="button"
                                        @click="openInvoiceModal(ord)"
                                        class="px-2.5 py-1 rounded-md bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-semibold cursor-pointer"
                                    >
                                        Facturar
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!orders.data?.length">
                                <td colspan="6" class="px-3 py-8 text-center text-xs text-slate-400">
                                    No hay pedidos ni comprobantes con los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div v-if="orders.links?.length > 3" class="flex flex-wrap justify-end gap-1 pt-2 border-t border-slate-100">
                    <Link
                        v-for="(link, idx) in orders.links"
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

        <!-- MODAL 1: ESCOGER Y FACTURAR PEDIDO -->
        <div
            v-if="showInvoiceModal"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-4 my-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Facturar Pedido</h2>
                        <p class="text-xs text-slate-500">El pedido pasará directamente a estado Facturado.</p>
                    </div>
                    <button
                        type="button"
                        @click="showInvoiceModal = false"
                        class="px-2.5 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-100 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitInvoice" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Selecciona el pedido *</label>
                        <select
                            v-model="selectedPickerOrderId"
                            @change="onPickerChange"
                            class="w-full rounded-lg border-slate-300 text-sm"
                        >
                            <option v-for="pOrd in pendingOrders" :key="pOrd.id" :value="String(pOrd.id)">
                                {{ pOrd.order_number }} — {{ pOrd.customer?.full_name }} ({{ formatMoney(pOrd.total) }})
                            </option>
                        </select>
                    </div>

                    <div v-if="selectedOrderToInvoice" class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1">
                        <p><strong>Cliente:</strong> {{ selectedOrderToInvoice.customer?.full_name }}</p>
                        <p><strong>Ítems:</strong> {{ selectedOrderToInvoice.items?.length ?? 0 }} producto(s)</p>
                        <p><strong>Monto base pedido:</strong> {{ formatMoney(selectedOrderToInvoice.total) }}</p>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input v-model="invoiceForm.record_payment" type="checkbox" class="rounded border-slate-300" />
                        <span>Registrar pago de la factura al emitir</span>
                    </label>

                    <div v-if="invoiceForm.record_payment" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Medio de pago</label>
                            <select v-model="invoiceForm.payment_method" class="w-full rounded-lg border-slate-300 text-sm">
                                <option value="cash">Efectivo</option>
                                <option value="transfer">Transferencia / Nequi / Daviplata</option>
                                <option value="card">Tarjeta</option>
                                <option value="other">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Referencia (opcional)</label>
                            <input
                                v-model="invoiceForm.payment_reference"
                                type="text"
                                placeholder="Ej. Comprobante #123"
                                class="w-full rounded-lg border-slate-300 text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Observación (opcional)</label>
                        <input
                            v-model="invoiceForm.notes"
                            type="text"
                            class="w-full rounded-lg border-slate-300 text-sm"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showInvoiceModal = false"
                            class="py-2 px-4 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="invoiceForm.processing || !selectedPickerOrderId"
                            class="py-2 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ invoiceForm.processing ? 'Facturando...' : 'Pasar a Facturado' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: VER COMPROBANTE / FACTURA -->
        <div
            v-if="previewOrder"
            class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-5 my-auto">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <p class="text-xs uppercase tracking-wider font-bold text-amber-700">
                            {{ previewOrder.invoice?.invoice_number ? `Comprobante ${previewOrder.invoice.invoice_number}` : 'Comprobante de Pedido' }}
                        </p>
                        <h2 class="text-lg font-bold text-slate-900">
                            Pedido {{ previewOrder.order_number }} · {{ statusBadge(previewOrder.status).label }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            Cliente: {{ previewOrder.customer?.full_name }} ({{ previewOrder.customer?.document_type }} {{ previewOrder.customer?.document_number }})
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            onclick="window.print()"
                            class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Imprimir
                        </button>
                        <button
                            type="button"
                            @click="previewOrder = null"
                            class="px-2.5 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-100 cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Código</th>
                                <th class="px-3 py-2">Prenda</th>
                                <th class="px-3 py-2 text-center">Cant.</th>
                                <th class="px-3 py-2 text-right">Unitario</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in previewOrder.items" :key="item.id">
                                <td class="px-3 py-2 text-slate-500">{{ item.product_code }}</td>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ item.product_name }}</td>
                                <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                                <td class="px-3 py-2 text-right">{{ formatMoney(item.unit_price) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ formatMoney(item.line_subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-3">
                    <div class="w-60 space-y-1 text-xs">
                        <div class="flex justify-between">
                            <span>Subtotal:</span>
                            <span>{{ formatMoney(previewOrder.subtotal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Impuesto:</span>
                            <span>{{ formatMoney(previewOrder.tax_amount) }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold text-slate-900 pt-1 border-t border-slate-100">
                            <span>Total:</span>
                            <span>{{ formatMoney(previewOrder.total) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>