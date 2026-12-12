<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();

const adminUser = computed(() => page.props.auth?.admin ?? null);
const storeSetting = computed(() => page.props.storeSetting ?? null);
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const logout = () => {
    router.post(route('admin.logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-100 text-slate-800 flex flex-col md:flex-row">
        <aside class="w-full md:w-64 bg-slate-900 text-slate-100 flex flex-col justify-between shrink-0">
            <div>
                <div class="px-6 py-5 border-b border-slate-800 flex items-center gap-3">
                    <img
                        v-if="storeSetting?.logo_url"
                        :src="storeSetting.logo_url"
                        alt="Logo"
                        class="w-10 h-10 rounded-lg object-cover bg-white p-0.5 shrink-0"
                    />
                    <div class="min-w-0">
                        <span class="text-[11px] uppercase tracking-widest text-amber-400 font-semibold block">
                            Panel Privado
                        </span>
                        <h2 class="text-base font-bold text-white truncate">
                            {{ storeSetting?.trade_name || 'Almacén de Ropa' }}
                        </h2>
                    </div>
                </div>

                <nav class="p-4 space-y-1 text-sm">
                    <Link
                        :href="route('admin.categories.index')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.categories.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Categorías</span>
                    </Link>

                    <Link
                        :href="route('admin.products.index')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.products.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Productos</span>
                    </Link>

                    <Link
                        :href="route('admin.inventory.index')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.inventory.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Inventario</span>
                    </Link>

                    <Link
                        :href="route('admin.settings.edit')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.settings.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Configuración Almacén</span>
                    </Link>

                    <Link
                        :href="route('admin.profile.edit')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.profile.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Usuario y Perfil</span>
                    </Link>
                    <Link
                        :href="route('admin.orders.index')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.orders.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Pedidos</span>
                    </Link>
                </nav>
            </div>

            <div class="p-4 border-t border-slate-800 space-y-3" v-if="adminUser">
                <div class="text-xs">
                    <p class="font-semibold text-white truncate">{{ adminUser.name }}</p>
                    <p class="text-slate-400 truncate">{{ adminUser.email }}</p>
                </div>

                <button
                    type="button"
                    @click="logout"
                    class="w-full py-2 px-3 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold transition cursor-pointer"
                >
                    Cerrar sesión
                </button>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
                <slot name="header">
                    <h1 class="text-xl font-semibold text-slate-900">Administración</h1>
                </slot>

                <Link
                    :href="route('home')"
                    class="text-xs font-medium text-slate-600 hover:text-slate-900 underline"
                >
                    Ir al inicio
                </Link>
            </header>

            <main class="flex-1 p-6 max-w-6xl w-full mx-auto space-y-6">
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
        </div>
    </div>
</template>