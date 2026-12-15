<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();
const store = computed(() => page.props.storeSetting ?? null);
const customer = computed(() => page.props.auth?.customer ?? null);
const cartCount = computed(() => Number(page.props.cartCount ?? 0));
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const logout = () => {
    router.post(route('store.logout'));
};
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-stone-800 flex flex-col selection:bg-amber-200 selection:text-stone-950">
        <!-- Encabezado principal de la tienda -->
        <header class="bg-white/95 backdrop-blur-xs border-b border-stone-200/90 sticky top-0 z-30 shadow-2xs">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
                <!-- Logo y nombre con estilo editorial -->
                <Link :href="route('home')" class="flex items-center gap-3.5 min-w-0 group">
                    <img
                        v-if="store?.logo_url"
                        :src="store.logo_url"
                        :alt="store?.trade_name || 'Logo del almacén'"
                        class="h-12 sm:h-14 w-auto max-w-36 rounded-xl object-contain bg-stone-50 p-1 border border-stone-200/80 shadow-2xs group-hover:border-amber-400 transition"
                    />
                    <div class="min-w-0">
                        <span class="font-serif text-xl sm:text-2xl font-bold tracking-wide text-stone-950 group-hover:text-amber-800 transition block truncate">
                            {{ store?.trade_name || 'Almacén de Ropa' }}
                        </span>
                        <span class="hidden sm:block text-[10px] uppercase tracking-[0.2em] text-stone-400 font-semibold">
                            Tienda de Moda &amp; Estilo
                        </span>
                    </div>
                </Link>

                <!-- Navegación -->
                <nav class="flex flex-wrap items-center gap-2 sm:gap-4 text-sm">
                    <Link
                        :href="route('home')"
                        class="px-3 py-1.5 rounded-lg font-medium transition"
                        :class="route().current('home')
                            ? 'bg-stone-900 text-amber-300 font-semibold'
                            : 'text-stone-700 hover:bg-stone-100 hover:text-stone-950'"
                    >
                        Catálogo
                    </Link>

                    <template v-if="customer">
                        <Link
                            :href="route('store.cart.index')"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg font-medium transition border"
                            :class="route().current('store.cart.*')
                                ? 'bg-stone-900 text-white border-stone-900'
                                : 'bg-stone-50 text-stone-800 border-stone-200 hover:border-amber-500'"
                        >
                            <span>Carrito</span>
                            <span
                                class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full text-xs font-bold"
                                :class="cartCount > 0 ? 'bg-amber-500 text-stone-950' : 'bg-stone-200 text-stone-700'"
                            >
                                {{ cartCount }}
                            </span>
                        </Link>

                        <Link
                            :href="route('store.orders.index')"
                            class="px-3 py-1.5 rounded-lg font-medium transition"
                            :class="route().current('store.orders.*')
                                ? 'bg-stone-900 text-amber-300 font-semibold'
                                : 'text-stone-700 hover:bg-stone-100 hover:text-stone-950'"
                        >
                            Mis Pedidos
                        </Link>

                        <Link
                            :href="route('store.profile')"
                            class="px-3 py-1.5 rounded-lg font-medium transition"
                            :class="route().current('store.profile')
                                ? 'bg-stone-900 text-amber-300 font-semibold'
                                : 'text-stone-700 hover:bg-stone-100 hover:text-stone-950'"
                        >
                            {{ customer.full_name.split(' ')[0] }}
                        </Link>

                        <button
                            type="button"
                            @click="logout"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                        >
                            Salir
                        </button>
                    </template>

                    <template v-else>
                        <Link
                            :href="route('store.login')"
                            class="px-3.5 py-1.5 rounded-lg text-stone-700 hover:bg-stone-100 hover:text-stone-950 font-medium transition"
                        >
                            Ingresar
                        </Link>
                        <Link
                            :href="route('store.register')"
                            class="py-2 px-4 rounded-xl bg-stone-900 hover:bg-amber-600 text-white text-xs font-semibold transition shadow-2xs"
                        >
                            Registrarse
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Contenido principal -->
        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-7 space-y-6">
            <div
                v-if="flashSuccess"
                class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="flashError"
                class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-medium text-rose-800"
            >
                {{ flashError }}
            </div>

            <slot />
        </main>

        <!-- Pie de página -->
        <footer class="bg-stone-950 text-stone-300 border-t border-stone-800 py-8 mt-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <div class="text-center sm:text-left">
                    <p class="font-serif text-base font-bold text-white tracking-wide">
                        {{ store?.trade_name || 'Almacén de Ropa' }}
                    </p>
                    <p v-if="store?.address || store?.city" class="text-stone-400 mt-0.5">
                        {{ [store?.address, store?.city].filter(Boolean).join(' · ') }}
                    </p>
                </div>
                <p class="text-stone-400">
                    Catálogo y pedidos en línea · Atención personalizada
                </p>
            </div>
        </footer>
    </div>
</template>