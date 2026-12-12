<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    subtotal: { type: Number, default: 0 },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';

const updateQty = (item, newQty) => {
    if (newQty < 1) return;
    router.patch(route('store.cart.update', item.id), { quantity: newQty }, { preserveScroll: true });
};

const removeItem = (item) => {
    router.delete(route('store.cart.destroy', item.id), { preserveScroll: true });
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Carrito de Compras" />

    <StoreLayout>
        <h1 class="text-2xl font-bold text-stone-900">Mi Carrito</h1>

        <div v-if="items.length" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 divide-y divide-stone-100 shadow-sm">
                <div v-for="item in items" :key="item.id" class="p-4 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <img
                            v-if="item.product?.main_image_url"
                            :src="item.product.main_image_url"
                            alt=""
                            class="w-16 h-16 rounded-lg object-cover border border-stone-200 shrink-0"
                        />
                        <div class="min-w-0">
                            <p class="font-semibold text-stone-900 truncate">{{ item.product?.name }}</p>
                            <p class="text-xs text-stone-500">
                                Unitario: {{ formatMoney(item.product?.sale_price ?? 0) }} · Stock: {{ item.product?.stock ?? 0 }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <input
                            type="number"
                            min="1"
                            :max="item.product?.stock ?? 1"
                            :value="item.quantity"
                            @change="updateQty(item, Number($event.target.value))"
                            class="w-16 rounded-lg border-stone-300 text-sm text-center"
                        />
                        <p class="font-bold text-stone-900 w-24 text-right">{{ formatMoney(item.line_subtotal) }}</p>
                        <button
                            type="button"
                            @click="removeItem(item)"
                            class="text-xs text-rose-600 hover:underline cursor-pointer"
                        >
                            Quitar
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm h-fit space-y-4">
                <h2 class="text-base font-bold text-stone-900">Resumen del carrito</h2>
                <div class="flex justify-between text-sm text-stone-700">
                    <span>Subtotal</span>
                    <span class="font-bold text-stone-900">{{ formatMoney(subtotal) }}</span>
                </div>
                <p class="text-xs text-stone-500">
                    Los impuestos y el total final del pedido se calcularán y confirmarán al generar el pedido en la siguiente fase.
                </p>
                <Link
                    :href="route('home')"
                    class="block w-full text-center py-2.5 rounded-lg border border-stone-300 text-xs font-semibold text-stone-700 hover:bg-stone-50"
                >
                    Seguir comprando
                </Link>
            </div>
        </div>

        <div v-else class="bg-white rounded-2xl border border-stone-200 p-10 text-center space-y-3">
            <p class="text-stone-500 text-sm">Tu carrito está vacío.</p>
            <Link :href="route('home')" class="inline-block py-2 px-4 rounded-lg bg-stone-900 text-white text-xs font-semibold">
                Explorar catálogo
            </Link>
        </div>
    </StoreLayout>
</template>