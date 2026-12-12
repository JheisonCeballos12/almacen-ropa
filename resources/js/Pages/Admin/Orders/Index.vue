<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const statusLabels = {
    pending: 'Pendiente',
    in_review: 'En revisión',
    approved: 'Aprobado',
    preparing: 'En preparación',
    ready: 'Listo',
    delivered: 'Entregado',
    cancelled: 'Cancelado',
};

const applyFilters = () => {
    router.get(
        route('admin.orders.index'),
        { search: search.value, status: status.value },
        { preserveState: true, replace: true }
    );
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Pedidos - Administración" />

    <AdminLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Pedidos de Clientes</h1>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
            <input
                v-model="search"
                @keyup.enter="applyFilters"
                type="text"
                placeholder="Buscar por número de pedido, cliente o documento..."
                class="flex-1 rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            />
            <select
                v-model="status"
                @change="applyFilters"
                class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
            >
                <option value="">Todos los estados</option>
                <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
            </select>
            <button
                type="button"
                @click="applyFilters"
                class="py-2 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold cursor-pointer"
            >
                Filtrar
            </button>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Número</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3 text-center">Ítems</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="order in orders.data" :key="order.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-900">{{ order.order_number }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ order.customer?.full_name }}</p>
                            <p class="text-xs text-slate-500">{{ order.customer?.document_type }} {{ order.customer?.document_number }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ order.ordered_at?.replace('T', ' ').substring(0, 16) }}</td>
                        <td class="px-4 py-3 text-center">{{ order.items_count }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                {{ statusLabels[order.status] ?? order.status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900">{{ formatMoney(order.total) }}</td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="route('admin.orders.show', order.id)" class="text-xs font-semibold text-amber-700 hover:underline">
                                Gestionar
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="!orders.data.length">
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            No hay pedidos registrados.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>