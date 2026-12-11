<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    product: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
});

const isEditing = Boolean(props.product);
const mainPreview = ref(props.product?.main_image_url ?? null);

const form = useForm({
    category_id: props.product?.category_id ?? (props.categories[0]?.id ?? ''),
    internal_code: props.product?.internal_code ?? '',
    barcode: props.product?.barcode ?? '',
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    brand: props.product?.brand ?? '',
    size: props.product?.size ?? '',
    color: props.product?.color ?? '',
    cost_price: props.product?.cost_price ?? 0,
    sale_price: props.product?.sale_price ?? 0,
    stock: props.product?.stock ?? 0,
    min_stock: props.product?.min_stock ?? 5,
    max_stock: props.product?.max_stock ?? '',
    main_image: null,
    remove_main_image: false,
    gallery: [],
    delete_image_ids: [],
    is_active: props.product ? Boolean(props.product.is_active) : true,
    is_published: props.product ? Boolean(props.product.is_published) : true,
});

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
    const url = isEditing
        ? route('admin.products.update', props.product.id)
        : route('admin.products.store');

    form.post(url, { forceFormData: true });
};
</script>

<template>
    <Head :title="isEditing ? 'Editar Producto' : 'Nuevo Producto'" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="text-xl font-semibold text-slate-900">
                    {{ isEditing ? 'Editar Producto' : 'Nuevo Producto' }}
                </h1>
                <Link :href="route('admin.products.index')" class="text-xs text-slate-600 hover:underline">
                    ← Volver al catálogo
                </Link>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6">
            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Información básica</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Categoría *</label>
                        <select
                            v-model="form.category_id"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option value="" disabled>Selecciona una categoría</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-600">{{ form.errors.category_id }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Código interno *</label>
                        <input
                            v-model="form.internal_code"
                            type="text"
                            required
                            placeholder="Ej. CAM-001"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.internal_code" class="mt-1 text-xs text-rose-600">{{ form.errors.internal_code }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Código de barras (opcional)</label>
                        <input
                            v-model="form.barcode"
                            type="text"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.barcode" class="mt-1 text-xs text-rose-600">{{ form.errors.barcode }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre del producto *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Ej. Camiseta Oversize Algodón Premium"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Marca</label>
                        <input
                            v-model="form.brand"
                            type="text"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Talla</label>
                        <input
                            v-model="form.size"
                            type="text"
                            placeholder="S, M, L, XL, 32..."
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Color</label>
                        <input
                            v-model="form.color"
                            type="text"
                            placeholder="Negro, Blanco, Azul..."
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Descripción</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        ></textarea>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Precios e inventario</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Precio costo *</label>
                        <input
                            v-model="form.cost_price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.cost_price" class="mt-1 text-xs text-rose-600">{{ form.errors.cost_price }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Precio venta *</label>
                        <input
                            v-model="form.sale_price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.sale_price" class="mt-1 text-xs text-rose-600">{{ form.errors.sale_price }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            {{ isEditing ? 'Stock actual' : 'Stock inicial *' }}
                        </label>
                        <input
                            v-model="form.stock"
                            type="number"
                            min="0"
                            :disabled="isEditing"
                            required
                            class="w-full rounded-lg border-slate-300 disabled:bg-slate-100 text-sm"
                        />
                        <p v-if="isEditing" class="mt-1 text-[11px] text-slate-500">
                            Se ajusta desde el módulo Inventario.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Stock mínimo *</label>
                        <input
                            v-model="form.min_stock"
                            type="number"
                            min="0"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Stock máximo</label>
                        <input
                            v-model="form.max_stock"
                            type="number"
                            min="0"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Imágenes y visibilidad</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Imagen principal</label>
                        <div class="flex items-center gap-4">
                            <div class="w-24 h-24 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden">
                                <img v-if="mainPreview" :src="mainPreview" alt="" class="w-full h-full object-cover" />
                                <span v-else class="text-xs text-slate-400">Sin imagen</span>
                            </div>
                            <div class="space-y-1">
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="onMainImageChange"
                                    class="block text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-900 file:text-white file:text-xs cursor-pointer"
                                />
                                <button
                                    v-if="mainPreview"
                                    type="button"
                                    @click="clearMainImage"
                                    class="text-xs text-rose-600 underline cursor-pointer"
                                >
                                    Quitar imagen principal
                                </button>
                            </div>
                        </div>
                        <p v-if="form.errors.main_image" class="mt-1 text-xs text-rose-600">{{ form.errors.main_image }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">
                            Galería adicional (opcional, máx. 8)
                        </label>
                        <input
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            @change="onGalleryChange"
                            class="block text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white file:text-xs cursor-pointer"
                        />

                        <div v-if="product?.images?.length" class="mt-3 flex flex-wrap gap-2">
                            <div
                                v-for="img in product.images"
                                :key="img.id"
                                class="relative w-16 h-16 rounded-lg overflow-hidden border"
                                :class="form.delete_image_ids.includes(img.id) ? 'opacity-40 border-rose-500' : 'border-slate-200'"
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
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-amber-600" />
                        <span>Producto activo en el sistema</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input v-model="form.is_published" type="checkbox" class="rounded border-slate-300 text-amber-600" />
                        <span>Publicado en la tienda virtual</span>
                    </label>
                </div>
            </section>

            <div class="flex gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="py-2.5 px-6 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer"
                >
                    {{ form.processing ? 'Guardando...' : 'Guardar producto' }}
                </button>
                <Link
                    :href="route('admin.products.index')"
                    class="py-2.5 px-5 rounded-lg border border-slate-300 text-slate-700 text-sm"
                >
                    Cancelar
                </Link>
            </div>
        </form>
    </AdminLayout>
</template>