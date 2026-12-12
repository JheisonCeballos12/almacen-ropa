<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();
const store = computed(() => page.props.storeSetting ?? null);
const customer = computed(() => page.props.auth?.customer ?? null);
const cartCount = computed(() => page.props.cartCount ?? 0);
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const logout = () => {
    router.post(route('store.logout'));
};
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-stone-800 flex flex-col">
        <header class="bg-white border-b border-stone-200 sticky top-0 z-20">
            <div class="max-w-6xl mx-auto px-4 py-3.5 flex items-center justify-between gap-4">
                <Link :href="route('home')" class="flex items-center gap-2.5 min-w-0">
                    <img
                        v-if="store?.logo_url"
                        :src="store.logo_url"
                        alt="Logo"
                        class="w-9 h-9 rounded-lg object-cover border border-stone-200"
                    />
                    <span class="font-bold text-lg text-stone-900 truncate">
                        {{ store?.trade_name || 'Almacén de Ropa' }}
                    </span>
                </Link>

                <nav class="flex items-center gap-3 sm:gap-5 text-sm">
                    <Link :href="route('home')" class="text-stone-700 hover:text-stone-950 font-medium">
                        Catálogo
                    </Link>

                    <template v-if="customer">
                        <Link :href="route('store.cart.index')" class="text-stone-700 hover:text-stone-950 font-medium">
                            Carrito ({{ cartCount }})
                        </Link>
                        <Link :href="route('store.profile')" class="text-stone-700 hover:text-stone-950 font-medium">
                            {{ customer.full_name.split(' ')[0] }}
                        </Link>
                        <Link :href="route('store.orders.index')" class="text-stone-700 hover:text-stone-950 font-medium">
                            Mis Pedidos
                        </Link>
                        <button
                            type="button"
                            @click="logout"
                            class="text-xs text-rose-600 hover:underline cursor-pointer"
                        >
                            Salir
                        </button>
                    </template>

                    <template v-else>
                        <Link :href="route('store.login')" class="text-stone-700 hover:text-stone-950 font-medium">
                            Ingresar
                        </Link>
                        <Link
                            :href="route('store.register')"
                            class="py-1.5 px-3 rounded-lg bg-stone-900 text-white text-xs font-semibold hover:bg-stone-800"
                        >
                            Registrarse
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 py-6 space-y-6">
            <div
                v-if="flashSuccess"
                class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="flashError"
                class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800"
            >
                {{ flashError }}
            </div>

            <slot />
        </main>

        <footer class="bg-white border-t border-stone-200 py-6 text-center text-xs text-stone-500">
            <p class="font-semibold text-stone-700">{{ store?.trade_name || 'Almacén de Ropa' }}</p>
            <p v-if="store?.address || store?.city" class="mt-1">
                {{ [store?.address, store?.city].filter(Boolean).join(' - ') }}
            </p>
        </footer>
    </div>
</template>