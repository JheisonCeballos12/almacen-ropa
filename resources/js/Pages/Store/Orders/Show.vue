<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

defineProps({
    order: { type: Object, required: true },
    customer: { type: Object, required: true },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';

const statusLabels = {
    pending: 'Pendiente',
    in_review: 'En revisión',
    approved: 'Aprobado',
    preparing: 'En preparación',
    ready: 'Listo',
    delivered: 'Entregado',
    cancelled: 'Cancelado',
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head :title="`Pedido ${order.order_number}`" />

    <StoreLayout>
        <div class="flex items-center justify-between">
            <Link :href="route('store.orders.index')" class="text-xs text-stone-600 hover:underline">← Volver a mis pedidos</Link>
            <button type="button" onclick="window.print()" class="py-1.5 px-3 rounded-lg border border-stone-300 text-xs font-semibold cursor-pointer">
                Imprimir / Guardar PDF
            </button>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-stone-100 pb-4">
                <div>
                    <h1 class="text-xl font-bold text-stone-900">Pedido {{ order.order_number }}</h1>
                    <p class="text-xs text-stone-500">Fecha: {{ order.ordered_at?.replace('T', ' ').substring(0, 16) }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-stone-100 text-stone-900 w-fit">
                    Estado: {{ statusLabels[order.status] ?? order.status }}
                </span>
            </div>

            <div class="text-xs text-stone-600 space-y-1">
                <p><strong>Cliente:</strong> {{ customer.full_name }} ({{ customer.document_type }} {{ customer.document_number }})</p>
                <p><strong>Entrega:</strong> {{ customer.address }} - {{ customer.city }} · Tel: {{ customer.phone }}</p>
                <p v-if="order.notes"><strong>Notas:</strong> {{ order.notes }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2">Código</th>
                            <th class="px-3 py-2">Producto</th>
                            <th class="px-3 py-2 text-center">Cant.</th>
                            <th class="px-3 py-2 text-right">Precio</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="item in order.items" :key="item.id">
                            <td class="px-3 py-2 text-xs text-stone-500">{{ item.product_code }}</td>
                            <td class="px-3 py-2 font-medium text-stone-900">{{ item.product_name }}</td>
                            <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
                            <td class="px-3 py-2 text-right">{{ formatMoney(item.unit_price) }}</td>
                            <td class="px-3 py-2 text-right font-semibold">{{ formatMoney(item.line_subtotal) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 pt-4 flex justify-end">
                <div class="w-full max-w-xs space-y-1.5 text-sm">
                    <div class="flex justify-between text-stone-600">
                        <span>Subtotal</span>
                        <span>{{ formatMoney(order.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <span>Impuesto ({{ page.props.storeSetting?.tax_name ?? 'IVA' }})</span>
                        <span>{{ formatMoney(order.tax_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-base font-bold text-stone-900 pt-1 border-t border-stone-100">
                        <span>Total</span>
                        <span>{{ formatMoney(order.total) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>