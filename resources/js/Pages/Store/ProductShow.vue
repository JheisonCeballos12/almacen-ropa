<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const props = defineProps({
    product: { type: Object, required: true },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';
const customer = page.props.auth?.customer ?? null;

const activeImage = ref(props.product.main_image_url ?? props.product.images?.[0]?.image_url ?? null);
const quantity = ref(1);

const addToCart = () => {
    if (!customer) {
        router.get(route('store.login'));
        return;
    }
    router.post(route('store.cart.store'), {
        product_id: props.product.id,
        quantity: quantity.value,
    }, { preserveScroll: true });
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head :title="`${product.name} - Tienda Virtual`" />

    <StoreLayout>
        <Link :href="route('home')" class="text-xs text-stone-600 hover:underline">← Volver al catálogo</Link>

        <div class="bg-white rounded-2xl border border-stone-200 p-6 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-3">
                <div class="aspect-square rounded-xl bg-stone-100 overflow-hidden border border-stone-200">
                    <img v-if="activeImage" :src="activeImage" :alt="product.name" class="w-full h-full object-cover" />
                    <div v-else class="w-full h-full flex items-center justify-center text-sm text-stone-400">Sin imagen</div>
                </div>

                <div v-if="product.main_image_url || product.images?.length" class="flex gap-2 flex-wrap">
                    <button
                        v-if="product.main_image_url"
                        type="button"
                        @click="activeImage = product.main_image_url"
                        class="w-16 h-16 rounded-lg overflow-hidden border cursor-pointer"
                    >
                        <img :src="product.main_image_url" alt="" class="w-full h-full object-cover" />
                    </button>
                    <button
                        v-for="img in product.images"
                        :key="img.id"
                        type="button"
                        @click="activeImage = img.image_url"
                        class="w-16 h-16 rounded-lg overflow-hidden border cursor-pointer"
                    >
                        <img :src="img.image_url" alt="" class="w-full h-full object-cover" />
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <p class="text-xs uppercase tracking-wider font-semibold text-stone-500">
                    {{ product.category?.name }}
                </p>
                <h1 class="text-2xl font-bold text-stone-900">{{ product.name }}</h1>
                <p class="text-2xl font-bold text-stone-900">{{ formatMoney(product.sale_price) }}</p>

                <div class="text-xs text-stone-600 space-y-1">
                    <p v-if="product.brand"><strong>Marca:</strong> {{ product.brand }}</p>
                    <p v-if="product.size"><strong>Talla:</strong> {{ product.size }}</p>
                    <p v-if="product.color"><strong>Color:</strong> {{ product.color }}</p>
                    <p>
                        <strong>Disponibilidad:</strong>
                        <span :class="product.stock > 0 ? 'text-emerald-700 font-semibold' : 'text-rose-600 font-semibold'">
                            {{ product.stock > 0 ? `${product.stock} unidades` : 'Agotado' }}
                        </span>
                    </p>
                </div>

                <p v-if="product.description" class="text-sm text-stone-700 leading-relaxed pt-2 border-t border-stone-100">
                    {{ product.description }}
                </p>

                <div v-if="product.stock > 0" class="pt-4 flex items-center gap-3">
                    <input
                        v-model="quantity"
                        type="number"
                        min="1"
                        :max="product.stock"
                        class="w-24 rounded-lg border-stone-300 text-sm"
                    />
                    <button
                        type="button"
                        @click="addToCart"
                        class="py-2.5 px-6 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold cursor-pointer"
                    >
                        Agregar al carrito
                    </button>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>