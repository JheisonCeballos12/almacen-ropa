<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import StoreLayout from '@/Layouts/StoreLayout.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currency = page.props.storeSetting?.currency_symbol ?? '$';
const customer = page.props.auth?.customer ?? null;

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');

const filterCatalog = (slug = null) => {
    if (slug !== null) category.value = slug;
    router.get(
        route('home'),
        { search: search.value, category: category.value },
        { preserveState: true, replace: true }
    );
};

const addToCart = (productId) => {
    if (!customer) {
        router.get(route('store.login'));
        return;
    }
    router.post(route('store.cart.store'), { product_id: productId, quantity: 1 }, { preserveScroll: true });
};

const formatMoney = (val) => `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Catálogo - Tienda Virtual" />

    <StoreLayout>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm flex flex-col md:flex-row gap-3">
            <input
                v-model="search"
                @keyup.enter="filterCatalog()"
                type="text"
                placeholder="Buscar prendas por nombre, marca, talla o color..."
                class="flex-1 rounded-lg border-stone-300 text-sm focus:border-stone-900 focus:ring-stone-900"
            />
            <button
                type="button"
                @click="filterCatalog()"
                class="py-2 px-5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold cursor-pointer"
            >
                Buscar
            </button>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                @click="filterCatalog('')"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer"
                :class="category === '' ? 'bg-stone-900 text-white' : 'bg-white border border-stone-200 text-stone-700 hover:bg-stone-100'"
            >
                Todas
            </button>
            <button
                v-for="cat in categories"
                :key="cat.id"
                type="button"
                @click="filterCatalog(cat.slug)"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer"
                :class="category === cat.slug ? 'bg-stone-900 text-white' : 'bg-white border border-stone-200 text-stone-700 hover:bg-stone-100'"
            >
                {{ cat.name }}
            </button>
        </div>

        <div v-if="products.data.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <article
                v-for="product in products.data"
                :key="product.id"
                class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm flex flex-col justify-between"
            >
                <div>
                    <Link :href="route('store.products.show', product.slug)" class="block aspect-square bg-stone-100 overflow-hidden">
                        <img
                            v-if="product.main_image_url"
                            :src="product.main_image_url"
                            :alt="product.name"
                            class="w-full h-full object-cover hover:scale-105 transition duration-300"
                        />
                        <div v-else class="w-full h-full flex items-center justify-center text-xs text-stone-400">
                            Sin imagen
                        </div>
                    </Link>

                    <div class="p-4 space-y-1.5">
                        <p class="text-[11px] uppercase tracking-wider text-stone-500 font-semibold">
                            {{ product.category?.name }}
                        </p>
                        <Link :href="route('store.products.show', product.slug)" class="font-bold text-stone-900 hover:underline block">
                            {{ product.name }}
                        </Link>
                        <p class="text-xs text-stone-500">
                            {{ [product.size && `Talla: ${product.size}`, product.color && `Color: ${product.color}`].filter(Boolean).join(' · ') || 'Prenda disponible' }}
                        </p>
                    </div>
                </div>

                <div class="px-4 pb-4 pt-2 border-t border-stone-100 flex items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-base text-stone-900">{{ formatMoney(product.sale_price) }}</p>
                        <p class="text-[11px]" :class="product.stock > 0 ? 'text-emerald-700' : 'text-rose-600'">
                            {{ product.stock > 0 ? `${product.stock} disponibles` : 'Agotado' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="product.stock <= 0"
                        @click="addToCart(product.id)"
                        class="py-2 px-3 rounded-lg bg-stone-900 hover:bg-stone-800 disabled:opacity-40 text-white text-xs font-semibold cursor-pointer"
                    >
                        + Carrito
                    </button>
                </div>
            </article>
        </div>

        <div v-else class="bg-white rounded-2xl border border-stone-200 p-10 text-center text-stone-500 text-sm">
            No se encontraron productos disponibles con los filtros actuales.
        </div>
    </StoreLayout>
</template>