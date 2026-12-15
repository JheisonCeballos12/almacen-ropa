<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

defineProps({
    orders: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const currency = computed(() => page.props.storeSetting?.currency_symbol ?? '$');

const formatMoney = (val) =>
    `${currency.value}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Mis pedidos - Tienda Virtual" />

    <StoreLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-stone-900">Mis pedidos</h1>
                    <p class="text-xs text-stone-500">Consulta el estado y detalle de los pedidos que has enviado.</p>
                </div>

                <div class="flex items-center gap-4 text-sm">
                    <Link :href="route('home')" class="font-medium text-stone-600 hover:text-stone-950">
                        ← Volver al catálogo
                    </Link>
                    <Link :href="route('store.cart.index')" class="font-semibold text-stone-900 hover:underline">
                        Ver carrito
                    </Link>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-4 py-3">Número</th>
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Detalle</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="ord in orders.data" :key="ord.id">
                                <td class="px-4 py-3 font-semibold text-stone-900">{{ ord.order_number }}</td>
                                <td class="px-4 py-3 text-xs text-stone-600">{{ ord.ordered_at }}</td>
                                <td class="px-4 py-3 text-xs font-medium uppercase">{{ ord.status }}</td>
                                <td class="px-4 py-3 text-right font-bold">{{ formatMoney(ord.total) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <Link
                                        :href="route('store.orders.show', ord.id)"
                                        class="text-xs font-semibold text-amber-800 hover:underline"
                                    >
                                        Ver pedido
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="!orders.data?.length">
                                <td colspan="5" class="px-4 py-6 text-center text-xs text-stone-400">
                                    Aún no has realizado pedidos.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>