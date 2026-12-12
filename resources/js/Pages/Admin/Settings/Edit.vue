<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    setting: {
        type: Object,
        required: true,
    },
});

const previewUrl = ref(props.setting.logo_url ?? null);

const form = useForm({
    trade_name: props.setting.trade_name ?? '',
    legal_name: props.setting.legal_name ?? '',
    tax_id: props.setting.tax_id ?? '',
    address: props.setting.address ?? '',
    city: props.setting.city ?? '',
    phone: props.setting.phone ?? '',
    email: props.setting.email ?? '',
    logo: null,
    remove_logo: false,
    currency_code: props.setting.currency_code ?? 'COP',
    currency_symbol: props.setting.currency_symbol ?? '$',
    tax_name: props.setting.tax_name ?? 'IVA',
    tax_rate: props.setting.tax_rate ?? 19.00,
    tax_included: Boolean(props.setting.tax_included),
    invoice_footer: props.setting.invoice_footer ?? '',
    electronic_invoicing_ready: Boolean(props.setting.electronic_invoicing_ready),
    electronic_invoicing_provider: props.setting.electronic_invoicing_provider ?? '',
});

const handleLogoChange = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    form.logo = file;
    form.remove_logo = false;
    previewUrl.value = URL.createObjectURL(file);
};

const removeLogo = () => {
    form.logo = null;
    form.remove_logo = true;
    previewUrl.value = null;
};

const submit = () => {
    form.post(route('admin.settings.update'), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Configuración del Almacén" />

    <AdminLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Configuración General del Almacén</h1>
        </template>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Identidad del establecimiento -->
            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Identidad comercial y fiscal</h2>
                    <p class="text-xs text-slate-500">
                        Estos datos aparecerán en la tienda virtual, encabezados de pedidos y facturas PDF.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Nombre comercial *
                        </label>
                        <input
                            v-model="form.trade_name"
                            type="text"
                            required
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.trade_name" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.trade_name }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Razón social (opcional)
                        </label>
                        <input
                            v-model="form.legal_name"
                            type="text"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.legal_name" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.legal_name }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            NIT o identificación
                        </label>
                        <input
                            v-model="form.tax_id"
                            type="text"
                            placeholder="Ej. 900.123.456-7"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.tax_id" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.tax_id }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Correo de contacto
                        </label>
                        <input
                            v-model="form.email"
                            type="email"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Teléfono
                        </label>
                        <input
                            v-model="form.phone"
                            type="text"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.phone }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Ciudad
                        </label>
                        <input
                            v-model="form.city"
                            type="text"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.city" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.city }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Dirección física
                        </label>
                        <input
                            v-model="form.address"
                            type="text"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                        <p v-if="form.errors.address" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.address }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Logo del almacén -->
            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Logo del almacén</h2>
                    <p class="text-xs text-slate-500">
                        Formatos permitidos: JPG, PNG o WEBP (máx. 2 MB).
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <div class="w-24 h-24 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden">
                        <img
                            v-if="previewUrl"
                            :src="previewUrl"
                            alt="Logo del almacén"
                            class="w-full h-full object-contain p-1"
                        />
                        <span v-else class="text-xs text-slate-400 text-center px-2">Sin logo</span>
                    </div>

                    <div class="space-y-2">
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="handleLogoChange"
                            class="block text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer"
                        />

                        <button
                            v-if="previewUrl"
                            type="button"
                            @click="removeLogo"
                            class="text-xs text-rose-600 hover:text-rose-700 font-medium underline cursor-pointer"
                        >
                            Quitar logo actual
                        </button>

                        <p v-if="form.errors.logo" class="text-xs text-rose-600">
                            {{ form.errors.logo }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Moneda, impuestos y documentos -->
            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Moneda, impuestos y facturación</h2>
                    <p class="text-xs text-slate-500">
                        Define el impuesto aplicable por defecto y los textos de tus facturas internas.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Código moneda *
                        </label>
                        <input
                            v-model="form.currency_code"
                            type="text"
                            required
                            placeholder="COP"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm uppercase"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Símbolo *
                        </label>
                        <input
                            v-model="form.currency_symbol"
                            type="text"
                            required
                            placeholder="$"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Nombre impuesto *
                        </label>
                        <input
                            v-model="form.tax_name"
                            type="text"
                            required
                            placeholder="IVA"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Porcentaje (%) *
                        </label>
                        <input
                            v-model="form.tax_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            required
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                    </div>
                </div>

                <div class="pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input
                            v-model="form.tax_included"
                            type="checkbox"
                            class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        />
                        <span>Los precios de venta de los productos ya incluyen el impuesto</span>
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        Nota / pie de página en facturas
                    </label>
                    <textarea
                        v-model="form.invoice_footer"
                        rows="3"
                        class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        placeholder="Texto legal o de agradecimiento para carta y tirilla..."
                    ></textarea>
                    <p v-if="form.errors.invoice_footer" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.invoice_footer }}
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input
                            v-model="form.electronic_invoicing_ready"
                            type="checkbox"
                            class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        />
                        <span>Preparar estructura para futura integración de facturación electrónica (DIAN)</span>
                    </label>

                    <div v-if="form.electronic_invoicing_ready" class="max-w-md">
                        <label class="block text-xs font-medium text-slate-600 mb-1">
                            Proveedor tecnológico previsto (opcional)
                        </label>
                        <input
                            v-model="form.electronic_invoicing_provider"
                            type="text"
                            placeholder="Ej. Proveedor Tecnológico Autorizado"
                            class="w-full rounded-lg border-slate-300 focus:border-amber-500 focus:ring-amber-500 text-sm"
                        />
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="py-2.5 px-6 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-sm font-semibold transition cursor-pointer"
                >
                    {{ form.processing ? 'Guardando configuración...' : 'Guardar configuración del almacén' }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>