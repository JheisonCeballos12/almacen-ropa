<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    order: { type: Object, required: true },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';
const selectedStatus = ref(props.order.status);

const statusLabels = {
    pending: 'Pendiente',
    in_review: 'En revisión',
    approved: 'Aprobado',
    preparing: 'En preparación',
    ready: 'Listo',
    delivered: 'Entregado',
    cancelled: 'Cancelado',
};

const updateStatus = () => {
    router.patch(
        route('admin.orders.update-status', props.order.id),
        { status: selectedStatus.value },
        { preserveScroll: true }
    );
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head :title="`Pedido ${order.order_number}`" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="text-xl font-semibold text-slate-900">Detalle del Pedido {{ order.order_number }}</h1>
                <Link :href="route('admin.orders.index')" class="text-xs text-slate-600 hover:underline">
                    ← Volver a pedidos
                </Link>
            </div>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="text-sm space-y-1">
                    <p><strong>Cliente:</strong> {{ order.customer?.full_name }}</p>
                    <p><strong>Documento:</strong> {{ order.customer?.document_type }} {{ order.customer?.document_number }}</p>
                    <p><strong>Contacto:</strong> {{ order.customer?.phone }} · {{ order.customer?.email }}</p>
                    <p><strong>Dirección:</strong> {{ order.customer?.address }} - {{ order.customer?.city }}</p>
                </div>

                <div class="flex items-center gap-2">
                    <select v-model="selectedStatus" class="rounded-lg border-slate-300 text-sm">
                        <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
                    </select>
                    <button
                        type="button"
                        @click="updateStatus"
                        class="py-2 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                    >
                        Actualizar estado
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Código</th>
                            <th class="px-3 py-2">Producto</th>
                            <th class="px-3 py-2 text-center">Cant.</th>
                            <th class="px-3 py-2 text-right">Precio</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in order.items" :key="item.id">
                            <td class="px-3 py-2 text-xs text-slate-500">{{ item.product_code }}</td>
                            <td class="px-3 py-2 font-medium text-slate-900">{{ item.product_name }}</td>
                            <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                            <td class="px-3 py-2 text-right">{{ formatMoney(item.unit_price) }}</td>
                            <td class="px-3 py-2 text-right font-semibold">{{ formatMoney(item.line_subtotal) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex justify-between items-end pt-4 border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    <p v-if="order.notes"><strong>Notas del cliente:</strong> {{ order.notes }}</p>
                    <p v-if="order.invoice">
                        <strong>Factura asociada:</strong> {{ order.invoice.invoice_number }} ({{ order.invoice.status }})
                    </p>
                </div>

                <div class="w-64 space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span>Subtotal:</span>
                        <span>{{ formatMoney(order.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Impuesto:</span>
                        <span>{{ formatMoney(order.tax_amount) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-base pt-1 border-t border-slate-100">
                        <span>Total:</span>
                        <span>{{ formatMoney(order.total) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>