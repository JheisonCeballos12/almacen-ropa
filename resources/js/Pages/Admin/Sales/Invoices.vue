<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    invoices: { type: Object, required: true },
    customers: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ count: 0, total: 0 }) },
    filters: { type: Object, default: () => ({ search: '', customer_id: '' }) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';
const selectedInvoice = ref(null);

const filterForm = useForm({
    search: props.filters.search ?? '',
    customer_id: props.filters.customer_id ?? '',
});

const applyFilters = () => {
    filterForm.get(route('admin.sales.invoices'), { preserveState: true, preserveScroll: true });
};

const formatMoney = (val) =>
    `${currency}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Facturas Emitidas" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full pr-2">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">Facturas y Comprobantes</h1>
                    <p class="text-xs text-slate-500">Consulta todas las ventas facturadas filtrando por cliente.</p>
                </div>
                <Link :href="route('admin.sales.pos')" class="py-2 px-4 rounded-xl bg-slate-900 text-white text-xs font-semibold">
                    Ir al Panel POS
                </Link>
            </div>
        </template>

        <div class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs text-slate-500">Facturas emitidas</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ stats.count }}</p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <p class="text-xs text-emerald-700">Total facturado</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ formatMoney(stats.total) }}</p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <input
                        v-model="filterForm.search"
                        type="text"
                        placeholder="Buscar por # factura, cliente o documento..."
                        class="md:col-span-5 rounded-lg border-slate-300 text-sm"
                    />
                    <select v-model="filterForm.customer_id" class="md:col-span-5 rounded-lg border-slate-300 text-sm">
                        <option value="">Todos los clientes</option>
                        <option v-for="c in customers" :key="c.id" :value="String(c.id)">
                            {{ c.full_name }} ({{ c.document_type }} {{ c.document_number }})
                        </option>
                    </select>
                    <button type="submit" class="md:col-span-2 py-2 px-4 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                        Filtrar
                    </button>
                </form>

                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-3">Factura</th>
                            <th class="px-3 py-3">Origen</th>
                            <th class="px-3 py-3">Cliente</th>
                            <th class="px-3 py-3">Fecha emisión</th>
                            <th class="px-3 py-3 text-right">Total</th>
                            <th class="px-3 py-3 text-right">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="inv in invoices.data" :key="inv.id">
                            <td class="px-3 py-3 font-bold text-slate-900">{{ inv.invoice_number }}</td>
                            <td class="px-3 py-3 text-xs text-slate-600">
                                {{ inv.order ? `Pedido ${inv.order.order_number}` : 'Venta directa POS' }}
                            </td>
                            <td class="px-3 py-3 text-xs">
                                <p class="font-semibold text-slate-900">{{ inv.customer_name }}</p>
                                <p class="text-slate-400">{{ inv.customer_document }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ String(inv.issued_at).replace('T', ' ').substring(0, 16) }}</td>
                            <td class="px-3 py-3 text-right font-bold">{{ formatMoney(inv.total) }}</td>
                            <td class="px-3 py-3 text-right">
                                <button
                                    type="button"
                                    @click="selectedInvoice = inv"
                                    class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-xs font-semibold cursor-pointer"
                                >
                                    Ver factura
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!invoices.data?.length">
                            <td colspan="6" class="px-3 py-8 text-center text-xs text-slate-400">
                                No hay facturas emitidas todavía.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Comprobante de Factura -->
        <div v-if="selectedInvoice" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Factura {{ selectedInvoice.invoice_number }}</h2>
                        <p class="text-xs text-slate-500">
                            {{ selectedInvoice.customer_name }} · {{ selectedInvoice.customer_document }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="window.print()" class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-semibold cursor-pointer">
                            Imprimir
                        </button>
                        <button type="button" @click="selectedInvoice = null" class="px-2 py-1 text-xs text-slate-500 cursor-pointer">✕</button>
                    </div>
                </div>

                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                        <tr>
                            <th class="px-2 py-2">Código</th>
                            <th class="px-2 py-2">Producto</th>
                            <th class="px-2 py-2 text-center">Cant.</th>
                            <th class="px-2 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in selectedInvoice.items" :key="item.id">
                            <td class="px-2 py-2 text-slate-500">{{ item.product_code }}</td>
                            <td class="px-2 py-2 font-medium">{{ item.product_name }}</td>
                            <td class="px-2 py-2 text-center">{{ item.quantity }}</td>
                            <td class="px-2 py-2 text-right font-semibold">{{ formatMoney(item.line_subtotal) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="text-right font-bold text-base text-slate-900 border-t border-slate-100 pt-3">
                    Total facturado: {{ formatMoney(selectedInvoice.total) }}
                </div>
            </div>
        </div>
    </AdminLayout>
</template>