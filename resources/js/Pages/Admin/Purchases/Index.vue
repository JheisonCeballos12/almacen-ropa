<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ToastNotification from '@/Components/ToastNotification.vue';

const props = defineProps({
    purchases: { type: Object, required: true },
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const page = usePage();
const currency = computed(() => page.props.storeSetting?.currency_symbol ?? '$');
const toast = ref(null);

const search = ref(props.filters.search ?? '');
const productQuery = ref('');
const showProductDropdown = ref(false);
const showPurchaseModal = ref(false);
const showSupplierModal = ref(false);
const selectedPurchase = ref(null);

const purchaseForm = useForm({
    supplier_id: props.suppliers[0]?.id ?? '',
    reference_document: '',
    notes: '',
    items: [],
});

const supplierForm = useForm({
    name: '',
    document_number: '',
    phone: '',
    city: '',
    address: '',
});

const matchingProducts = computed(() => {
    const q = productQuery.value.trim().toLowerCase();
    if (!q) return props.products.slice(0, 25);

    return props.products
        .filter((p) => {
            const name = String(p.name || '').toLowerCase();
            const code = String(p.internal_code || '').toLowerCase();
            return name.includes(q) || code.includes(q);
        })
        .slice(0, 40);
});

const applySearch = () => {
    router.get(
        route('admin.purchases.index'),
        { search: search.value.trim() },
        { preserveState: true, replace: true }
    );
};

const openPurchaseModal = () => {
    purchaseForm.reset();
    purchaseForm.clearErrors();
    purchaseForm.supplier_id = props.suppliers[0]?.id ?? '';
    purchaseForm.items = [];
    productQuery.value = '';
    showProductDropdown.value = false;
    showPurchaseModal.value = true;
};

const selectProductToAdd = (prod) => {
    if (!prod) return;

    const existing = purchaseForm.items.find((i) => i.product_id === prod.id);
    if (existing) {
        existing.quantity = Number(existing.quantity || 0) + 1;
    } else {
        purchaseForm.items.push({
            product_id: prod.id,
            internal_code: prod.internal_code,
            name: prod.name,
            current_stock: Number(prod.stock ?? 0),
            quantity: 1,
            unit_cost: Number(prod.cost_price ?? 0),
            unit_sale_price: Number(prod.sale_price ?? 0),
        });
    }

    productQuery.value = '';
    showProductDropdown.value = false;
};

const removeItem = (idx) => {
    purchaseForm.items.splice(idx, 1);
};

const totalCost = computed(() =>
    purchaseForm.items.reduce(
        (sum, item) => sum + Number(item.unit_cost || 0) * Number(item.quantity || 0),
        0
    )
);

const submitPurchase = () => {
    purchaseForm.post(route('admin.purchases.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showPurchaseModal.value = false;
            purchaseForm.reset();
            toast.value = {
                type: 'success',
                message: 'Compra guardada: se actualizaron cantidades, precios y stock del almacén.',
            };
        },
        onError: () => {
            toast.value = {
                type: 'error',
                message: 'Revisa los campos de la compra y agrega al menos un producto.',
            };
        },
    });
};

const submitSupplier = () => {
    supplierForm.post(route('admin.suppliers.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showSupplierModal.value = false;
            supplierForm.reset();
            toast.value = {
                type: 'success',
                message: 'Proveedor registrado correctamente.',
            };
        },
    });
};

const formatMoney = (val) =>
    `${currency.value}${Number(val ?? 0).toLocaleString('es-CO', { minimumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Compras a Proveedores" />

    <AdminLayout>
        <ToastNotification :custom-toast="toast" @close="toast = null" />

        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full">
                <div>
                    <h1 class="font-serif text-xl font-bold text-stone-900">Compras a Proveedores</h1>
                    <p class="text-xs text-stone-500">
                        Registra compras, alimenta cantidades y ajusta costos o precios de venta.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="showSupplierModal = true"
                        class="py-2 px-3.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-800 text-xs font-semibold transition cursor-pointer"
                    >
                        + Nuevo proveedor
                    </button>
                    <button
                        type="button"
                        @click="openPurchaseModal"
                        class="py-2 px-4 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 text-white text-xs font-bold transition cursor-pointer"
                    >
                        + Registrar compra
                    </button>
                </div>
            </div>
        </template>

        <div class="space-y-4">
            <!-- Buscador de historial de compras -->
            <div class="bg-white rounded-2xl border border-stone-200/90 p-3.5 shadow-2xs flex gap-2.5 max-w-lg">
                <input
                    v-model="search"
                    @keyup.enter="applySearch"
                    type="text"
                    placeholder="Buscar por # compra, proveedor o soporte..."
                    class="flex-1 rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />
                <button
                    type="button"
                    @click="applySearch"
                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-bold cursor-pointer"
                >
                    Buscar
                </button>
            </div>

            <!-- Tabla de compras con scroll propio -->
            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                <div class="max-h-[32rem] overflow-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="bg-stone-900 text-stone-200 text-[11px] uppercase tracking-wider sticky top-0 z-10">
                            <tr>
                                <th class="px-4 py-3">Compra</th>
                                <th class="px-4 py-3">Proveedor</th>
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3 text-center">Ítems</th>
                                <th class="px-4 py-3 text-right">Total costo</th>
                                <th class="px-4 py-3 text-right">Detalle</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="pur in purchases.data" :key="pur.id" class="hover:bg-stone-50">
                                <td class="px-4 py-3">
                                    <p class="font-mono font-bold text-stone-900">{{ pur.purchase_number }}</p>
                                    <p v-if="pur.reference_document" class="text-[11px] text-stone-400">
                                        Soporte: {{ pur.reference_document }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-semibold text-stone-900">{{ pur.supplier?.name ?? '—' }}</p>
                                    <p class="text-stone-400">{{ pur.supplier?.city || '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-600 whitespace-nowrap">
                                    {{ String(pur.purchased_at || '').replace('T', ' ').substring(0, 16) }}
                                </td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-stone-700">
                                    {{ pur.items?.length ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-stone-900 whitespace-nowrap">
                                    {{ formatMoney(pur.total_cost) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        @click="selectedPurchase = pur"
                                        class="px-3 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-semibold cursor-pointer"
                                    >
                                        Ver compra
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!purchases.data?.length">
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-stone-400">
                                    Aún no hay compras registradas. Usa "+ Registrar compra" para alimentar productos.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="purchases.links?.length > 3" class="flex flex-wrap justify-end gap-1 p-3 border-t border-stone-100">
                    <Link
                        v-for="(link, idx) in purchases.links"
                        :key="idx"
                        :href="link.url || '#'"
                        v-html="link.label"
                        class="px-3 py-1 rounded-lg text-xs border"
                        :class="[
                            link.active ? 'bg-stone-950 text-white border-stone-950 font-semibold' : 'bg-white text-stone-600 border-stone-200',
                            !link.url ? 'opacity-40 pointer-events-none' : 'hover:bg-stone-50',
                        ]"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL 1: REGISTRAR COMPRA -->
        <div
            v-if="showPurchaseModal"
            @click="showProductDropdown = false"
            class="fixed inset-0 z-50 bg-stone-950/60 backdrop-blur-2xs flex items-center justify-center p-4"
        >
            <div
                @click.stop
                class="bg-white rounded-2xl border border-stone-200 max-w-4xl w-full max-h-[88vh] flex flex-col shadow-2xl overflow-hidden"
            >
                <div class="px-6 py-4 bg-stone-950 text-white flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-amber-400 font-bold">Compras</p>
                        <h2 class="font-serif text-lg font-bold">Nueva Compra a Proveedor</h2>
                    </div>
                    <button type="button" @click="showPurchaseModal = false" class="text-stone-300 hover:text-white text-sm cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="submitPurchase" class="p-6 overflow-y-auto flex-1 space-y-5">
                    <!-- Encabezado de compra -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Proveedor *</label>
                            <select v-model="purchaseForm.supplier_id" required class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                                <option value="" disabled>Selecciona proveedor</option>
                                <option v-for="s in suppliers" :key="s.id" :value="s.id">
                                    {{ s.name }} {{ s.city ? `(${s.city})` : '' }}
                                </option>
                            </select>
                            <p v-if="purchaseForm.errors.supplier_id" class="mt-1 text-xs text-rose-600">{{ purchaseForm.errors.supplier_id }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">N° factura o soporte</label>
                            <input v-model="purchaseForm.reference_document" type="text" placeholder="Ej. FAC-045" class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Observación</label>
                            <input v-model="purchaseForm.notes" type="text" placeholder="Opcional" class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500" />
                        </div>
                    </div>

                    <!-- Buscador de productos por nombre o código (sin desplegable infinito) -->
                    <div class="relative" @click.stop>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">
                            Buscar producto por nombre o código
                        </label>
                        <div class="relative">
                            <input
                                v-model="productQuery"
                                @focus="showProductDropdown = true"
                                @input="showProductDropdown = true"
                                type="text"
                                placeholder="Escribe el nombre o código de la prenda para añadir..."
                                class="w-full rounded-xl border-stone-300 text-sm pr-9 focus:border-amber-500 focus:ring-amber-500"
                            />
                            <button
                                v-if="productQuery"
                                type="button"
                                @click="productQuery = ''"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-stone-400 hover:text-stone-700 cursor-pointer"
                            >
                                ✕
                            </button>
                        </div>

                        <!-- Resultados filtrados con scroll propio -->
                        <div
                            v-if="showProductDropdown"
                            class="mt-1.5 rounded-xl border border-stone-200 bg-white shadow-lg max-h-52 overflow-y-auto divide-y divide-stone-100"
                        >
                            <button
                                v-for="p in matchingProducts"
                                :key="p.id"
                                type="button"
                                @click="selectProductToAdd(p)"
                                class="w-full px-3.5 py-2.5 text-left hover:bg-amber-50/70 flex items-center justify-between gap-3 transition cursor-pointer"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-stone-900 truncate">{{ p.name }}</p>
                                    <p class="font-mono text-[11px] text-stone-500">
                                        {{ p.internal_code }} · Stock: {{ p.stock }}
                                    </p>
                                </div>
                                <div class="text-right text-[11px] shrink-0">
                                    <span class="text-stone-500 block">C: {{ formatMoney(p.cost_price) }}</span>
                                    <span class="font-semibold text-emerald-700">V: {{ formatMoney(p.sale_price) }}</span>
                                </div>
                            </button>

                            <div v-if="!matchingProducts.length" class="px-4 py-4 text-center text-xs text-stone-400">
                                No hay productos que coincidan con "{{ productQuery }}".
                            </div>
                        </div>
                    </div>

                    <p v-if="purchaseForm.errors.items" class="text-xs text-rose-600 font-medium">{{ purchaseForm.errors.items }}</p>

                    <!-- Lista de productos agregados con scroll propio -->
                    <div class="border border-stone-200 rounded-xl overflow-hidden">
                        <div class="max-h-60 overflow-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead class="bg-stone-50 border-b border-stone-200 uppercase text-stone-500 sticky top-0 z-10">
                                    <tr>
                                        <th class="px-3 py-2.5">Producto</th>
                                        <th class="px-3 py-2.5 text-center">Stock</th>
                                        <th class="px-3 py-2.5 text-center">Cantidad</th>
                                        <th class="px-3 py-2.5 text-right">Precio costo</th>
                                        <th class="px-3 py-2.5 text-right">Precio venta</th>
                                        <th class="px-3 py-2.5 text-right">Subtotal</th>
                                        <th class="px-3 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    <tr v-for="(item, idx) in purchaseForm.items" :key="item.product_id">
                                        <td class="px-3 py-2">
                                            <p class="font-semibold text-stone-900">{{ item.name }}</p>
                                            <p class="font-mono text-[10px] text-stone-400">{{ item.internal_code }}</p>
                                        </td>
                                        <td class="px-3 py-2 text-center font-semibold text-stone-600">
                                            {{ item.current_stock }}
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input
                                                v-model.number="item.quantity"
                                                type="number"
                                                min="1"
                                                required
                                                class="w-16 rounded-lg border-stone-300 text-center font-bold focus:border-amber-500 focus:ring-amber-500"
                                            />
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <input
                                                v-model.number="item.unit_cost"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                required
                                                class="w-24 rounded-lg border-stone-300 text-right focus:border-amber-500 focus:ring-amber-500"
                                            />
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <input
                                                v-model.number="item.unit_sale_price"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                required
                                                class="w-24 rounded-lg border-stone-300 text-right font-semibold text-emerald-800 focus:border-amber-500 focus:ring-amber-500"
                                            />
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-stone-900 whitespace-nowrap">
                                            {{ formatMoney(Number(item.unit_cost || 0) * Number(item.quantity || 0)) }}
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <button
                                                type="button"
                                                @click="removeItem(idx)"
                                                class="text-rose-600 hover:underline cursor-pointer"
                                            >
                                                Quitar
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="!purchaseForm.items.length">
                                        <td colspan="7" class="px-3 py-6 text-center text-stone-400">
                                            Busca y selecciona productos arriba para alimentar cantidades y precios.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-stone-100">
                        <p class="text-sm font-bold text-stone-900">Total compra: {{ formatMoney(totalCost) }}</p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="showPurchaseModal = false"
                                class="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="purchaseForm.processing || !purchaseForm.items.length"
                                class="px-5 py-2 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 disabled:opacity-40 text-white text-xs font-bold transition cursor-pointer"
                            >
                                {{ purchaseForm.processing ? 'Guardando...' : 'Guardar compra' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: NUEVO PROVEEDOR -->
        <div v-if="showSupplierModal" class="fixed inset-0 z-50 bg-stone-950/60 backdrop-blur-2xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-stone-200 max-w-md w-full overflow-hidden shadow-2xl">
                <div class="px-6 py-4 bg-stone-950 text-white flex items-center justify-between">
                    <h2 class="font-serif text-lg font-bold">Nuevo Proveedor</h2>
                    <button type="button" @click="showSupplierModal = false" class="text-stone-300 hover:text-white text-sm cursor-pointer">✕</button>
                </div>

                <form @submit.prevent="submitSupplier" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nombre / Fábrica *</label>
                        <input v-model="supplierForm.name" type="text" required placeholder="Ej. Productora Bogotá" class="w-full rounded-xl border-stone-300 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">NIT / Documento</label>
                            <input v-model="supplierForm.document_number" type="text" class="w-full rounded-xl border-stone-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Teléfono</label>
                            <input v-model="supplierForm.phone" type="text" class="w-full rounded-xl border-stone-300 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Ciudad</label>
                        <input v-model="supplierForm.city" type="text" placeholder="Ej. Bogotá" class="w-full rounded-xl border-stone-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showSupplierModal = false" class="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="supplierForm.processing" class="px-5 py-2 rounded-xl bg-stone-950 text-white text-xs font-bold cursor-pointer">
                            Guardar proveedor
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 3: DETALLE DE COMPRA -->
        <div v-if="selectedPurchase" class="fixed inset-0 z-50 bg-stone-950/60 backdrop-blur-2xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl border border-stone-200 max-w-2xl w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between border-b border-stone-100 pb-3">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-stone-900">Compra {{ selectedPurchase.purchase_number }}</h2>
                        <p class="text-xs text-stone-500">Proveedor: {{ selectedPurchase.supplier?.name }}</p>
                    </div>
                    <button type="button" @click="selectedPurchase = null" class="text-xs text-stone-500 cursor-pointer">✕</button>
                </div>

                <div class="max-h-64 overflow-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-stone-50 border-b border-stone-200 uppercase text-stone-500 sticky top-0">
                            <tr>
                                <th class="px-2 py-2">Producto</th>
                                <th class="px-2 py-2 text-center">Cant.</th>
                                <th class="px-2 py-2 text-right">Costo</th>
                                <th class="px-2 py-2 text-right">Venta</th>
                                <th class="px-2 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="it in selectedPurchase.items" :key="it.id">
                                <td class="px-2 py-2 font-medium">{{ it.product?.name }}</td>
                                <td class="px-2 py-2 text-center">{{ it.quantity }}</td>
                                <td class="px-2 py-2 text-right">{{ formatMoney(it.unit_cost) }}</td>
                                <td class="px-2 py-2 text-right text-emerald-700 font-semibold">{{ formatMoney(it.unit_sale_price) }}</td>
                                <td class="px-2 py-2 text-right font-bold">{{ formatMoney(it.line_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="text-right font-bold text-base text-stone-900 border-t border-stone-100 pt-3">
                    Total compra: {{ formatMoney(selectedPurchase.total_cost) }}
                </div>
            </div>
        </div>
    </AdminLayout>
</template>