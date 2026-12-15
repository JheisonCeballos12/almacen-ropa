<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';
const managingOrder = ref(null);

const filterForm = useForm({ search: props.filters.search ?? '' });

const manageForm = useForm({
    notes: '',
    items: [],
});

const openManageModal = (order) => {
    managingOrder.value = order;
    manageForm.clearErrors();
    manageForm.notes = order.notes ?? '';
    manageForm.items = order.items.map((item) => ({
        id: item.id,
        product_code: item.product_code,
        product_name: item.product_name,
        unit_price: Number(item.unit_price),
        stock: item.product?.stock ?? 0,
        quantity: Number(item.quantity),
    }));
};

const saveManagedOrder = () => {
    if (!managingOrder.value) return;
    manageForm.patch(route('admin.orders.update-items', managingOrder.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            managingOrder.value = null;
        },
    });
};

const markReadyForPos = (order) => {
    router.patch(route('admin.orders.mark-ready', order.id), {}, { preserveScroll: true });
};

const deleteOrder = (order) => {
    if (!confirm(`¿Eliminar el pedido ${order.order_number}?`)) return;
    router.delete(route('admin.orders.destroy', order.id), { preserveScroll: true });
};

const formatMoney = (val) =>
    `${currency}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Alistamiento de Pedidos" />

    <AdminLayout>
        <template #header>
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Alistamiento de Pedidos</h1>
                <p class="text-xs text-slate-500">
                    Verifica existencias físicas, ajusta cantidades y envía el pedido listo al Panel POS.
                </p>
            </div>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
            <form @submit.prevent="filterForm.get(route('admin.orders.index'), { preserveState: true })" class="flex gap-3 max-w-lg">
                <input
                    v-model="filterForm.search"
                    type="text"
                    placeholder="Buscar pedido o cliente..."
                    class="flex-1 rounded-lg border-slate-300 text-sm"
                />
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Buscar
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-3">Pedido</th>
                            <th class="px-3 py-3">Cliente</th>
                            <th class="px-3 py-3">Prendas</th>
                            <th class="px-3 py-3 text-right">Total estimado</th>
                            <th class="px-3 py-3 text-right">Acciones de alistamiento</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ord in orders.data" :key="ord.id">
                            <td class="px-3 py-3 font-semibold text-slate-900">{{ ord.order_number }}</td>
                            <td class="px-3 py-3 text-xs">
                                <p class="font-semibold text-slate-900">{{ ord.customer?.full_name }}</p>
                                <p class="text-slate-400">{{ ord.customer?.phone }} · {{ ord.customer?.city }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">
                                {{ ord.items?.length ?? 0 }} ítem(s)
                            </td>
                            <td class="px-3 py-3 text-right font-bold">{{ formatMoney(ord.total) }}</td>
                            <td class="px-3 py-3 text-right space-x-2 whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="openManageModal(ord)"
                                    class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-semibold cursor-pointer"
                                >
                                    Gestionar cantidades
                                </button>
                                <button
                                    type="button"
                                    @click="markReadyForPos(ord)"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                                >
                                    Listo para POS →
                                </button>
                                <button
                                    type="button"
                                    @click="deleteOrder(ord)"
                                    class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs cursor-pointer"
                                >
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!orders.data?.length">
                            <td colspan="5" class="px-3 py-8 text-center text-xs text-slate-400">
                                No hay pedidos pendientes por alistar.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Gestionar Cantidades en Alistamiento -->
        <div v-if="managingOrder" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Alistar Pedido {{ managingOrder.order_number }}</h2>
                        <p class="text-xs text-slate-500">Cliente: {{ managingOrder.customer?.full_name }}</p>
                    </div>
                    <button type="button" @click="managingOrder = null" class="text-xs text-slate-500 cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="saveManagedOrder" class="space-y-4">
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                        <div v-for="item in manageForm.items" :key="item.id" class="p-3 flex items-center justify-between gap-4 bg-white">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ item.product_name }}</p>
                                <p class="text-xs text-slate-400">
                                    Código: {{ item.product_code }} · En inventario: {{ item.stock }} · Unit: {{ formatMoney(item.unit_price) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="text-xs text-slate-500">Cant.:</label>
                                <input
                                    v-model.number="item.quantity"
                                    type="number"
                                    min="1"
                                    class="w-20 rounded-lg border-slate-300 text-sm text-center font-semibold"
                                />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Observación de alistamiento</label>
                        <input v-model="manageForm.notes" type="text" class="w-full rounded-lg border-slate-300 text-sm" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="managingOrder = null" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold cursor-pointer">
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="manageForm.processing"
                            class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer"
                        >
                            Guardar ajuste
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>