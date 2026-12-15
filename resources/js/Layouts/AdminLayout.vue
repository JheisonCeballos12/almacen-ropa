<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import ToastNotification from '@/Components/ToastNotification.vue';

const page = usePage();

const adminUser = computed(() => page.props.auth?.admin ?? null);
const storeSetting = computed(() => page.props.storeSetting ?? null);

const isSalesRoute = computed(
    () =>
        route().current('admin.orders.*') ||
        route().current('admin.sales.pos') ||
        route().current('admin.sales.invoices')
);

const isWarehouseRoute = computed(
    () =>
        route().current('admin.products.*') ||
        route().current('admin.categories.*') ||
        route().current('admin.purchases.*') ||
        route().current('admin.inventory.*')
);

const isConfigRoute = computed(
    () =>
        route().current('admin.settings.*') ||
        route().current('admin.users.*') ||
        route().current('admin.profile.*')
);

const openSales = ref(isSalesRoute.value);
const openWarehouse = ref(isWarehouseRoute.value);
const openConfig = ref(isConfigRoute.value);

watch(isSalesRoute, (active) => {
    if (active) openSales.value = true;
});

watch(isWarehouseRoute, (active) => {
    if (active) openWarehouse.value = true;
});

watch(isConfigRoute, (active) => {
    if (active) openConfig.value = true;
});

const logout = () => {
    router.post(route('admin.logout'));
};
</script>

<template>
    <div class="min-h-screen bg-stone-100 text-stone-800 flex flex-col md:flex-row selection:bg-amber-200 selection:text-stone-950">
        <!-- Notificación emergente global -->
        <ToastNotification />

        <!-- Barra lateral fija con scroll interno -->
        <aside class="w-full md:w-64 md:h-screen md:sticky md:top-0 bg-stone-950 text-stone-100 flex flex-col justify-between shrink-0 border-r border-stone-800/90">
            <!-- Encabezado superior fijo del sidebar -->
            <div class="px-5 py-4 border-b border-stone-800/90 space-y-3.5 bg-gradient-to-b from-stone-900 to-stone-950 shrink-0">
                <div class="flex items-center gap-3.5">
                    <img
                        v-if="storeSetting?.logo_url"
                        :src="storeSetting.logo_url"
                        :alt="storeSetting?.trade_name || 'Logo del almacén'"
                        class="w-12 h-12 rounded-xl object-contain bg-stone-50 p-1 ring-1 ring-amber-400/40 shrink-0 shadow-xs"
                    />
                    <div class="min-w-0">
                        <span class="text-[10px] uppercase tracking-[0.2em] text-amber-400 font-bold block">
                            Gestión del Almacén
                        </span>
                        <h2 class="font-serif text-lg font-bold text-white tracking-wide truncate">
                            {{ storeSetting?.trade_name || 'Almacén de Ropa' }}
                        </h2>
                    </div>
                </div>

                <a
                    :href="route('home')"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-full inline-flex items-center justify-between px-3.5 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 border border-amber-400/35 text-xs font-semibold text-amber-300 hover:text-amber-200 transition"
                >
                    <span>Tienda virtual</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>

            <!-- Menú con barra de scroll independiente -->
            <nav class="flex-1 overflow-y-auto p-3.5 space-y-1.5 text-sm [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-stone-950 [&::-webkit-scrollbar-thumb]:bg-stone-700 [&::-webkit-scrollbar-thumb]:rounded-full hover:[&::-webkit-scrollbar-thumb]:bg-stone-600">
                <!-- 1. Panel de venta (desplegable) -->
                <div class="rounded-xl overflow-hidden">
                    <button
                        type="button"
                        @click="openSales = !openSales"
                        :aria-expanded="openSales"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-left font-medium transition cursor-pointer"
                        :class="isSalesRoute
                            ? 'bg-stone-900 text-amber-300 font-semibold'
                            : 'text-stone-200 hover:bg-stone-900 hover:text-white'"
                    >
                        <span>Panel de venta</span>
                        <span class="text-xs transition-transform duration-200" :class="openSales ? 'rotate-180' : ''">
                            ▾
                        </span>
                    </button>

                    <div v-show="openSales" class="mt-1 ml-2 pl-3 border-l border-stone-800 space-y-1">
                        <Link
                            :href="route('admin.orders.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.orders.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Alistamiento pedidos
                        </Link>

                        <Link
                            :href="route('admin.sales.pos')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.sales.pos')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Panel POS
                        </Link>

                        <Link
                            :href="route('admin.sales.invoices')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.sales.invoices')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Facturas
                        </Link>
                    </div>
                </div>

                <!-- 2. Almacén (desplegable: Productos, Categorías, Compras, Inventario) -->
                <div class="rounded-xl overflow-hidden">
                    <button
                        type="button"
                        @click="openWarehouse = !openWarehouse"
                        :aria-expanded="openWarehouse"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-left font-medium transition cursor-pointer"
                        :class="isWarehouseRoute
                            ? 'bg-stone-900 text-amber-300 font-semibold'
                            : 'text-stone-200 hover:bg-stone-900 hover:text-white'"
                    >
                        <span>Almacén</span>
                        <span class="text-xs transition-transform duration-200" :class="openWarehouse ? 'rotate-180' : ''">
                            ▾
                        </span>
                    </button>

                    <div v-show="openWarehouse" class="mt-1 ml-2 pl-3 border-l border-stone-800 space-y-1">
                        <Link
                            :href="route('admin.products.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.products.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Productos
                        </Link>

                        <Link
                            :href="route('admin.categories.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.categories.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Categorías
                        </Link>

                        <Link
                            :href="route('admin.purchases.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.purchases.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Compras
                        </Link>

                        <Link
                            :href="route('admin.inventory.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.inventory.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Inventario
                        </Link>
                    </div>
                </div>

                <!-- 3. Clientes (principal) -->
                <Link
                    :href="route('admin.customers.index')"
                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium transition"
                    :class="route().current('admin.customers.*')
                        ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                        : 'text-stone-200 hover:bg-stone-900 hover:text-white'"
                >
                    <span>Clientes</span>
                </Link>

                <!-- 4. Configuración Almacén (principal desplegable) -->
                <div class="rounded-xl overflow-hidden pt-1">
                    <button
                        type="button"
                        @click="openConfig = !openConfig"
                        :aria-expanded="openConfig"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-left font-medium transition cursor-pointer"
                        :class="isConfigRoute
                            ? 'bg-stone-900 text-amber-300 font-semibold'
                            : 'text-stone-200 hover:bg-stone-900 hover:text-white'"
                    >
                        <span>Configuración Almacén</span>
                        <span class="text-xs transition-transform duration-200" :class="openConfig ? 'rotate-180' : ''">
                            ▾
                        </span>
                    </button>

                    <div v-show="openConfig" class="mt-1 ml-2 pl-3 border-l border-stone-800 space-y-1">
                        <Link
                            :href="route('admin.settings.edit')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.settings.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Datos del Almacén
                        </Link>

                        <Link
                            :href="route('admin.users.index')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.users.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Usuarios del Sistema
                        </Link>

                        <Link
                            :href="route('admin.profile.edit')"
                            class="block px-3 py-2 rounded-lg text-xs transition"
                            :class="route().current('admin.profile.*')
                                ? 'bg-amber-500 text-stone-950 font-semibold shadow-2xs'
                                : 'text-stone-300 hover:bg-stone-900 hover:text-white'"
                        >
                            Usuario y Perfil
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- Pie fijo del sidebar: usuario administrador y cerrar sesión -->
            <div class="p-4 border-t border-stone-800/90 bg-stone-900/60 space-y-3 shrink-0" v-if="adminUser">
                <div class="text-xs px-1">
                    <p class="font-semibold text-white truncate">{{ adminUser.name }}</p>
                    <p class="text-stone-400 truncate">{{ adminUser.email }}</p>
                </div>

                <button
                    type="button"
                    @click="logout"
                    class="w-full py-2 px-3 rounded-xl bg-rose-600/90 hover:bg-rose-600 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Cerrar sesión
                </button>
            </div>
        </aside>

        <!-- Cuerpo principal -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white/95 backdrop-blur-xs border-b border-stone-200/90 px-6 py-4 flex items-center justify-between gap-4 shadow-2xs sticky top-0 z-20">
                <slot name="header">
                    <h1 class="font-serif text-xl font-bold text-stone-900">Administración</h1>
                </slot>
            </header>

            <main class="flex-1 p-6 max-w-6xl w-full mx-auto space-y-6">
                <slot />
            </main>
        </div>
    </div>
</template>