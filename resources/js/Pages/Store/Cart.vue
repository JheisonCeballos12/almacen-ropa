<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const props = defineProps({
    cart: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const currency = computed(() => page.props.storeSetting?.currency_symbol ?? '$');
const showConfirmModal = ref(false);

const orderForm = useForm({
    notes: '',
});

const formatMoney = (val) =>
    `${currency.value}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;

const updateQty = (itemId, quantity) => {
    if (quantity < 1) return;
    router.patch(route('store.cart.update', itemId), { quantity }, { preserveScroll: true });
};

const removeItem = (itemId) => {
    router.delete(route('store.cart.destroy', itemId), { preserveScroll: true });
};

const submitOrder = () => {
    orderForm.post(route('store.orders.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmModal.value = false;
            orderForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Mi carrito - Tienda Virtual" />

    <StoreLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-stone-900">Carrito de compras</h1>
                    <p class="text-xs text-stone-500">Revisa tus cantidades antes de enviar tu pedido.</p>
                </div>

                <div class="flex items-center gap-4 text-sm">
                    <Link :href="route('home')" class="font-medium text-stone-600 hover:text-stone-950">
                        ← Seguir comprando
                    </Link>
                    <Link :href="route('store.orders.index')" class="font-semibold text-stone-900 hover:underline">
                        Mis pedidos
                    </Link>
                </div>
            </div>

            <p
                v-if="orderForm.errors.cart"
                class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700"
            >
                {{ orderForm.errors.cart }}
            </p>

            <div v-if="cart.items?.length" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 divide-y divide-stone-100 shadow-xs">
                    <div
                        v-for="item in cart.items"
                        :key="item.id"
                        class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    >
                        <div>
                            <p class="font-semibold text-stone-900">{{ item.product?.name }}</p>
                            <p class="text-xs text-stone-400">
                                Código: {{ item.product?.internal_code }} · Stock: {{ item.product?.stock }}
                            </p>
                            <p class="text-xs font-medium text-stone-700 mt-1">
                                Unitario: {{ formatMoney(item.unit_price) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="updateQty(item.id, item.quantity - 1)"
                                :disabled="item.quantity <= 1"
                                class="px-2.5 py-1 rounded-lg border border-stone-300 text-xs font-bold disabled:opacity-40 cursor-pointer"
                            >
                                -
                            </button>
                            <span class="text-sm font-semibold w-6 text-center">{{ item.quantity }}</span>
                            <button
                                type="button"
                                @click="updateQty(item.id, item.quantity + 1)"
                                :disabled="item.quantity >= (item.product?.stock ?? 0)"
                                class="px-2.5 py-1 rounded-lg border border-stone-300 text-xs font-bold disabled:opacity-40 cursor-pointer"
                            >
                                +
                            </button>

                            <span class="text-sm font-bold text-stone-900 w-24 text-right">
                                {{ formatMoney(item.line_subtotal) }}
                            </span>

                            <button
                                type="button"
                                @click="removeItem(item.id)"
                                class="text-xs font-medium text-rose-600 hover:underline ml-2 cursor-pointer"
                            >
                                Quitar
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-xs space-y-4 h-fit">
                    <h2 class="text-base font-bold text-stone-900">Resumen del pedido</h2>
                    <div class="flex justify-between text-sm">
                        <span class="text-stone-600">Subtotal estimado</span>
                        <span class="font-bold text-stone-900">{{ formatMoney(cart.subtotal) }}</span>
                    </div>

                    <button
                        type="button"
                        @click="showConfirmModal = true"
                        class="w-full py-3 px-4 rounded-xl bg-stone-900 hover:bg-amber-600 text-white text-sm font-semibold transition cursor-pointer"
                    >
                        Enviar pedido
                    </button>
                </div>
            </div>

            <div v-else class="bg-white rounded-2xl border border-stone-200 p-8 text-center space-y-3">
                <p class="text-sm text-stone-500">Tu carrito está vacío.</p>
                <Link
                    :href="route('home')"
                    class="inline-block py-2 px-4 rounded-xl bg-stone-900 text-white text-xs font-semibold"
                >
                    Explorar productos
                </Link>
            </div>

            <!-- Modal de confirmación de pedido -->
            <div
                v-if="showConfirmModal"
                class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            >
                <div class="bg-white rounded-2xl border border-stone-200 max-w-md w-full p-6 shadow-xl space-y-4">
                    <h2 class="text-base font-bold text-stone-900">Confirmar envío de pedido</h2>
                    <p class="text-xs text-stone-600">
                        Al confirmar, se generará tu pedido y se reservarán las unidades en inventario.
                    </p>

                    <div>
                        <label class="block text-xs font-medium text-stone-700 mb-1">Notas adicionales (opcional)</label>
                        <textarea
                            v-model="orderForm.notes"
                            rows="3"
                            placeholder="Ej. Talla o instrucción de entrega..."
                            class="w-full rounded-lg border-stone-300 text-sm"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showConfirmModal = false"
                            class="py-2 px-4 rounded-lg border border-stone-300 text-xs font-medium cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="submitOrder"
                            :disabled="orderForm.processing"
                            class="py-2 px-4 rounded-lg bg-stone-900 hover:bg-stone-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ orderForm.processing ? 'Enviando...' : 'Confirmar pedido' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>