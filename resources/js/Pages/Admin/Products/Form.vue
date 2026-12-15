<script setup>
import { ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    product: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    embedded: { type: Boolean, default: false },
});

const emit = defineEmits(['saved', 'cancel']);

const isEditing = ref(Boolean(props.product));
const mainPreview = ref(props.product?.main_image_url ?? null);

const buildInitialForm = (prod) => ({
    category_id: prod?.category_id ?? (props.categories[0]?.id ?? ''),
    internal_code: prod?.internal_code ?? '',
    barcode: prod?.barcode ?? '',
    name: prod?.name ?? '',
    description: prod?.description ?? '',
    brand: prod?.brand ?? '',
    size: prod?.size ?? '',
    color: prod?.color ?? '',
    cost_price: prod?.cost_price ?? 0,
    sale_price: prod?.sale_price ?? 0,
    stock: prod?.stock ?? 0,
    min_stock: prod?.min_stock ?? 5,
    max_stock: prod?.max_stock ?? '',
    main_image: null,
    remove_main_image: false,
    gallery: [],
    delete_image_ids: [],
    is_active: prod ? Boolean(prod.is_active) : true,
    is_published: prod ? Boolean(prod.is_published) : true,
});

const form = useForm(buildInitialForm(props.product));

watch(
    () => props.product,
    (prod) => {
        isEditing.value = Boolean(prod);
        mainPreview.value = prod?.main_image_url ?? null;
        form.defaults(buildInitialForm(prod));
        form.reset();
        form.clearErrors();
    },
    { immediate: true }
);

const onMainImageChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.main_image = file;
    form.remove_main_image = false;
    mainPreview.value = URL.createObjectURL(file);
};

const clearMainImage = () => {
    form.main_image = null;
    form.remove_main_image = true;
    mainPreview.value = null;
};

const onGalleryChange = (e) => {
    form.gallery = Array.from(e.target.files || []);
};

const toggleDeleteGalleryImage = (imageId) => {
    const idx = form.delete_image_ids.indexOf(imageId);
    if (idx === -1) {
        form.delete_image_ids.push(imageId);
    } else {
        form.delete_image_ids.splice(idx, 1);
    }
};

const submit = () => {
    const url = isEditing.value && props.product?.id
        ? route('admin.products.update', props.product.id)
        : route('admin.products.store');

    form.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (!isEditing.value) {
                form.reset();
                mainPreview.value = null;
            }
            emit('saved');
        },
    });
};
</script>

<template>
    <Head v-if="!embedded" :title="isEditing ? 'Editar Producto' : 'Nuevo Producto'" />

    <component :is="embedded ? 'div' : AdminLayout">
        <template v-if="!embedded" #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="font-serif text-xl font-bold text-stone-900">
                    {{ isEditing ? 'Editar Producto' : 'Nuevo Producto' }}
                </h1>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-5">
            <section class="bg-stone-50/70 rounded-2xl border border-stone-200/90 p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-stone-200/70 pb-2.5">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-stone-800">
                        Información básica de la prenda
                    </h2>
                    <span class="text-[11px] text-stone-500">Campos con * obligatorios</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Categoría *</label>
                        <select
                            v-model="form.category_id"
                            required
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option value="" disabled>Selecciona una categoría</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-600">{{ form.errors.category_id }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Código interno *</label>
                        <input
                            v-model="form.internal_code"
                            type="text"
                            required
                            placeholder="Ej. CAM-001"
                            class="w-full rounded-xl border-stone-300 bg-white text-sm font-mono focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.internal_code" class="mt-1 text-xs text-rose-600">{{ form.errors.internal_code }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Código de barras</label>
                        <input
                            v-model="form.barcode"
                            type="text"
                            placeholder="Opcional"
                            class="w-full rounded-xl border-stone-300 bg-white text-sm font-mono focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.barcode" class="mt-1 text-xs text-rose-600">{{ form.errors.barcode }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nombre del producto *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Ej. Camiseta Oversize Algodón Premium"
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Marca / Línea</label>
                        <input
                            v-model="form.brand"
                            type="text"
                            placeholder="Ej. Línea Bogotá"
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Talla</label>
                        <input
                            v-model="form.size"
                            type="text"
                            placeholder="S, M, L, XL, 32..."
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Color</label>
                        <input
                            v-model="form.color"
                            type="text"
                            placeholder="Negro, Blanco, Azul..."
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Descripción</label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            placeholder="Detalles de tela, estampado o corte..."
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        ></textarea>
                    </div>
                </div>
            </section>

            <section class="bg-stone-50/70 rounded-2xl border border-stone-200/90 p-5 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-stone-800 border-b border-stone-200/70 pb-2.5">
                    Precios e inventario
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Precio costo *</label>
                        <input
                            v-model="form.cost_price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.cost_price" class="mt-1 text-xs text-rose-600">{{ form.errors.cost_price }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Precio venta *</label>
                        <input
                            v-model="form.sale_price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.sale_price" class="mt-1 text-xs text-rose-600">{{ form.errors.sale_price }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">
                            {{ isEditing ? 'Stock actual' : 'Stock inicial *' }}
                        </label>
                        <input
                            v-model="form.stock"
                            type="number"
                            min="0"
                            :disabled="isEditing"
                            required
                            class="w-full rounded-xl border-stone-300 bg-white disabled:bg-stone-100 text-sm"
                        />
                        <p v-if="isEditing" class="mt-1 text-[11px] text-stone-500">
                            Ajustable en Inventario.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Stock mínimo *</label>
                        <input
                            v-model="form.min_stock"
                            type="number"
                            min="0"
                            required
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Stock máximo</label>
                        <input
                            v-model="form.max_stock"
                            type="number"
                            min="0"
                            class="w-full rounded-xl border-stone-300 bg-white text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                </div>
            </section>

            <section class="bg-stone-50/70 rounded-2xl border border-stone-200/90 p-5 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-stone-800 border-b border-stone-200/70 pb-2.5">
                    Imágenes y visibilidad
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-2">Imagen principal</label>
                        <div class="flex items-center gap-4">
                            <div class="w-20 h-20 rounded-xl border border-stone-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                                <img v-if="mainPreview" :src="mainPreview" alt="" class="w-full h-full object-cover" />
                                <span v-else class="text-[11px] text-stone-400">Sin foto</span>
                            </div>
                            <div class="space-y-1.5 min-w-0">
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="onMainImageChange"
                                    class="block w-full text-xs text-stone-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-stone-900 file:text-white file:text-xs file:font-semibold cursor-pointer"
                                />
                                <button
                                    v-if="mainPreview"
                                    type="button"
                                    @click="clearMainImage"
                                    class="text-xs font-medium text-rose-600 hover:underline cursor-pointer"
                                >
                                    Quitar imagen principal
                                </button>
                            </div>
                        </div>
                        <p v-if="form.errors.main_image" class="mt-1 text-xs text-rose-600">{{ form.errors.main_image }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-2">
                            Galería adicional (opcional, máx. 8)
                        </label>
                        <input
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            @change="onGalleryChange"
                            class="block w-full text-xs text-stone-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-stone-800 file:text-white file:text-xs file:font-semibold cursor-pointer"
                        />

                        <div v-if="product?.images?.length" class="mt-3 flex flex-wrap gap-2">
                            <div
                                v-for="img in product.images"
                                :key="img.id"
                                class="relative w-14 h-14 rounded-lg overflow-hidden border"
                                :class="form.delete_image_ids.includes(img.id) ? 'opacity-40 border-rose-500' : 'border-stone-200'"
                            >
                                <img :src="img.image_url" alt="" class="w-full h-full object-cover" />
                                <button
                                    type="button"
                                    @click="toggleDeleteGalleryImage(img.id)"
                                    class="absolute top-0.5 right-0.5 bg-rose-600 text-white text-[10px] px-1 rounded cursor-pointer"
                                >
                                    {{ form.delete_image_ids.includes(img.id) ? '↺' : '✕' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap gap-6">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-stone-700 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-stone-300 text-amber-600 focus:ring-amber-500" />
                        <span>Producto activo en el almacén</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-stone-700 cursor-pointer">
                        <input v-model="form.is_published" type="checkbox" class="rounded border-stone-300 text-amber-600 focus:ring-amber-500" />
                        <span>Publicado en la tienda virtual</span>
                    </label>
                </div>
            </section>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-stone-200">
                <button
                    v-if="embedded"
                    type="button"
                    @click="emit('cancel')"
                    class="py-2.5 px-4 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold transition cursor-pointer"
                >
                    Cancelar
                </button>
                <Link
                    v-else
                    :href="route('admin.products.index')"
                    class="py-2.5 px-4 rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold transition"
                >
                    Cancelar
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="py-2.5 px-6 rounded-xl bg-stone-950 hover:bg-amber-500 hover:text-stone-950 disabled:opacity-50 text-white text-xs font-bold transition cursor-pointer"
                >
                    {{ form.processing ? 'Guardando...' : (isEditing ? 'Actualizar producto' : 'Guardar producto') }}
                </button>
            </div>
        </form>
    </component>
</template>