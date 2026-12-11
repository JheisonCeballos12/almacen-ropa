<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

const page = usePage();

const adminUser = computed(() => page.props.auth?.admin ?? null);
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const logout = () => {
    router.post(route('admin.logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-100 text-slate-800 flex flex-col md:flex-row">
        <!-- Menú lateral -->
        <aside class="w-full md:w-64 bg-slate-900 text-slate-100 flex flex-col justify-between shrink-0">
            <div>
                <div class="px-6 py-5 border-b border-slate-800">
                    <span class="text-xs uppercase tracking-widest text-amber-400 font-semibold">
                        Panel Privado
                    </span>
                    <h2 class="text-lg font-bold text-white mt-1">
                        Almacén de Ropa
                    </h2>
                </div>

                <nav class="p-4 space-y-1 text-sm">
                    <Link
                        :href="route('admin.profile.edit')"
                        class="flex items-center justify-between px-3 py-2.5 rounded-lg transition"
                        :class="route().current('admin.profile.*')
                            ? 'bg-amber-500 text-slate-950 font-semibold'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                    >
                        <span>Usuario y Perfil</span>
                        <span class="text-xs opacity-80">Admin</span>
                    </Link>

                    <div class="pt-4 mt-4 border-t border-slate-800 px-3 text-xs uppercase tracking-wider text-slate-500">
                        Próximos módulos
                    </div>
                    <div class="px-3 py-2 text-xs text-slate-400">
                        Configuración, Categorías, Productos, Inventario, Pedidos y Facturación se habilitarán en sus fases correspondientes.
                    </div>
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

        <!-- Contenido principal -->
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

            <main class="flex-1 p-6 max-w-5xl w-full mx-auto space-y-6">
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