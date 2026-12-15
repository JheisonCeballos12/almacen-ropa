<script setup>
import { onBeforeUnmount, ref } from 'vue';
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

const toast = ref({
    visible: false,
    message: '',
    type: 'success', // 'success' | 'error'
});

let toastTimer = null;

const triggerToast = (message, type = 'success') => {
    toast.value = {
        visible: true,
        message,
        type,
    };

    if (toastTimer) {
        clearTimeout(toastTimer);
    }

    toastTimer = setTimeout(() => {
        toast.value.visible = false;
    }, 2800);
};

onBeforeUnmount(() => {
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
});

const filterCatalog = (slug = null) => {
    if (slug !== null) category.value = slug;
    router.get(
        route('home'),
        { search: search.value, category: category.value },
        { preserveState: true, replace: true }
    );
};

const addToCart = (product) => {
    if (!customer) {
        router.get(route('store.login'));
        return;
    }

    router.post(
        route('store.cart.store'),
        { product_id: product.id, quantity: 1 },
        {
            preserveScroll: true,
            onSuccess: () => {
                triggerToast(`"${product.name}" se añadió al carrito.`, 'success');
            },
            onError: (errors) => {
                const firstError =
                    errors?.quantity ||
                    errors?.product_id ||
                    'No se pudo añadir la prenda al carrito.';
                triggerToast(firstError, 'error');
            },
        }
    );
};

const formatMoney = (val) =>
    `${currency}${Number(val).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Catálogo - Tienda Virtual" />

    <StoreLayout>
        <div class="space-y-7">
            <!-- Toast emergente que aparece y desaparece automáticamente -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-y-3 opacity-0 scale-95"
                enter-to-class="translate-y-0 opacity-100 scale-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 opacity-100 scale-100"
                leave-to-class="translate-y-2 opacity-0 scale-95"
            >
                <div
                    v-if="toast.visible"
                    role="status"
                    aria-live="polite"
                    class="fixed bottom-6 right-6 z-50 max-w-sm rounded-2xl px-4 py-3.5 shadow-xl border flex items-center gap-3 text-sm font-medium backdrop-blur-xs"
                    :class="toast.type === 'success'
                        ? 'bg-stone-950 text-stone-50 border-amber-400/40'
                        : 'bg-rose-950 text-rose-50 border-rose-400/40'"
                >
                    <span
                        class="w-2.5 h-2.5 rounded-full shrink-0"
                        :class="toast.type === 'success' ? 'bg-amber-400' : 'bg-rose-400'"
                    ></span>
                    <span>{{ toast.message }}</span>
                </div>
            </Transition>

            <!-- Banner editorial de almacén de ropa -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-stone-950 via-stone-900 to-stone-800 text-white shadow-lg border border-stone-800">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-center">
                    <div class="lg:col-span-7 p-7 sm:p-10 space-y-4">
                        <span class="inline-flex items-center gap-2 rounded-full bg-amber-400/15 border border-amber-300/30 px-3.5 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-300">
                            Nueva Colección · Estilo &amp; Presencia
                        </span>

                        <h1 class="font-serif text-3xl sm:text-4xl font-bold tracking-tight leading-tight text-white">
                            Prendas seleccionadas para cada ocasión
                        </h1>

                        <p class="text-sm text-stone-300 max-w-xl leading-relaxed">
                            Explora nuestras categorías, revisa tallas y colores disponibles y arma tu pedido en pocos clics con atención directa de nuestro almacén.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-3 text-xs text-stone-300">
                            <span class="px-3 py-1.5 rounded-xl bg-white/10 border border-white/10">
                                Tallas y colores reales
                            </span>
                            <span class="px-3 py-1.5 rounded-xl bg-white/10 border border-white/10">
                                Stock actualizado al instante
                            </span>
                        </div>
                    </div>

                    <div class="lg:col-span-5 h-56 sm:h-72 lg:h-full relative overflow-hidden bg-stone-800">
                        <img
                            src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1200&q=80"
                            alt="Exhibición de prendas en almacén de ropa"
                            class="w-full h-full object-cover object-center opacity-90"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-950/75 via-stone-950/20 to-transparent lg:bg-gradient-to-r lg:from-stone-900 lg:via-stone-900/30 lg:to-transparent"></div>
                    </div>
                </div>
            </section>

            <!-- Barra de búsqueda -->
            <div class="bg-white rounded-2xl border border-stone-200/90 p-4 sm:p-5 shadow-xs flex flex-col md:flex-row gap-3">
                <input
                    v-model="search"
                    @keyup.enter="filterCatalog()"
                    type="text"
                    placeholder="Buscar prendas por nombre, marca, talla o color..."
                    class="flex-1 rounded-xl border-stone-300 text-sm text-stone-800 placeholder:text-stone-400 focus:border-amber-600 focus:ring-amber-600"
                />
                <button
                    type="button"
                    @click="filterCatalog()"
                    class="py-2.5 px-6 rounded-xl bg-stone-900 hover:bg-amber-600 text-white text-sm font-semibold transition cursor-pointer"
                >
                    Buscar
                </button>
            </div>

            <!-- Filtros por categoría -->
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="filterCatalog('')"
                    class="px-4 py-2 rounded-full text-xs font-semibold transition cursor-pointer"
                    :class="category === ''
                        ? 'bg-stone-900 text-amber-300 shadow-xs'
                        : 'bg-white border border-stone-200 text-stone-700 hover:border-amber-500 hover:text-stone-950'"
                >
                    Todas
                </button>
                <button
                    v-for="cat in categories"
                    :key="cat.id"
                    type="button"
                    @click="filterCatalog(cat.slug)"
                    class="px-4 py-2 rounded-full text-xs font-semibold transition cursor-pointer"
                    :class="category === cat.slug
                        ? 'bg-stone-900 text-amber-300 shadow-xs'
                        : 'bg-white border border-stone-200 text-stone-700 hover:border-amber-500 hover:text-stone-950'"
                >
                    {{ cat.name }}
                </button>
            </div>

            <!-- Grid de productos -->
            <div v-if="products.data.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <article
                    v-for="product in products.data"
                    :key="product.id"
                    class="group bg-white rounded-2xl border border-stone-200/90 overflow-hidden shadow-xs hover:shadow-md hover:border-amber-400/60 transition flex flex-col justify-between"
                >
                    <div>
                        <Link :href="route('store.products.show', product.slug)" class="block aspect-square bg-stone-100 overflow-hidden">
                            <img
                                v-if="product.main_image_url"
                                :src="product.main_image_url"
                                :alt="product.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center text-xs text-stone-400">
                                Sin imagen
                            </div>
                        </Link>

                        <div class="p-4 space-y-1.5">
                            <p class="text-[11px] uppercase tracking-[0.14em] text-amber-700 font-bold">
                                {{ product.category?.name }}
                            </p>
                            <Link
                                :href="route('store.products.show', product.slug)"
                                class="font-bold text-stone-900 group-hover:text-amber-800 transition block leading-snug"
                            >
                                {{ product.name }}
                            </Link>
                            <p class="text-xs text-stone-500">
                                {{ [product.size && `Talla: ${product.size}`, product.color && `Color: ${product.color}`].filter(Boolean).join(' · ') || 'Prenda disponible' }}
                            </p>
                        </div>
                    </div>

                    <div class="px-4 pb-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2 bg-stone-50/50">
                        <div>
                            <p class="font-bold text-base text-stone-950">{{ formatMoney(product.sale_price) }}</p>
                            <p class="text-[11px] font-medium" :class="product.stock > 0 ? 'text-emerald-700' : 'text-rose-600'">
                                {{ product.stock > 0 ? `${product.stock} disponibles` : 'Agotado' }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="product.stock <= 0"
                            @click="addToCart(product)"
                            class="py-2 px-3.5 rounded-xl bg-stone-900 hover:bg-amber-600 disabled:opacity-40 text-white text-xs font-semibold transition cursor-pointer"
                        >
                            + Carrito
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="bg-white rounded-2xl border border-stone-200 p-10 text-center text-stone-500 text-sm">
                No se encontraron productos disponibles con los filtros actuales.
            </div>
        </div>
    </StoreLayout>
</template>