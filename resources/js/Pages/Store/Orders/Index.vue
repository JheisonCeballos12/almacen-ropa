<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

defineProps({
    orders: { type: Object, required: true },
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
    <Head title="Mis Pedidos" />

    <StoreLayout>
        <h1 class="text-2xl font-bold text-stone-900">Mis Pedidos</h1>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
                    <tr>
                        <th class="px-4 py-3">Pedido</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <tr v-for="order in orders.data" :key="order.id">
                        <td class="px-4 py-3 font-bold text-stone-900">{{ order.order_number }}</td>
                        <td class="px-4 py-3 text-xs text-stone-500">{{ order.ordered_at?.replace('T', ' ').substring(0, 16) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-stone-100 text-stone-800">
                                {{ statusLabels[order.status] ?? order.status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-stone-900">{{ formatMoney(order.total) }}</td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="route('store.orders.show', order.id)" class="text-xs font-semibold text-stone-900 underline">
                                Ver pedido
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="!orders.data.length">
                        <td colspan="5" class="px-4 py-8 text-center text-stone-500">
                            Aún no has realizado pedidos.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </StoreLayout>
</template>