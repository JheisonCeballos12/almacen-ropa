<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    category: { type: Object, default: null },
});

const isEditing = Boolean(props.category);
const previewUrl = ref(props.category?.image_url ?? null);

const form = useForm({
    name: props.category?.name ?? '',
    description: props.category?.description ?? '',
    image: null,
    remove_image: false,
    is_active: props.category ? Boolean(props.category.is_active) : true,
});

const onFileChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.image = file;
    form.remove_image = false;
    previewUrl.value = URL.createObjectURL(file);
};

const clearImage = () => {
    form.image = null;
    form.remove_image = true;
    previewUrl.value = null;
};

const submit = () => {
    const url = isEditing
        ? route('admin.categories.update', props.category.id)
        : route('admin.categories.store');

    form.post(url, { forceFormData: true });
};
</script>

<template>
    <Head :title="isEditing ? 'Editar Categoría' : 'Nueva Categoría'" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between w-full pr-4">
                <h1 class="text-xl font-semibold text-slate-900">
                    {{ isEditing ? 'Editar Categoría' : 'Nueva Categoría' }}
                </h1>
                <Link :href="route('admin.categories.index')" class="text-xs text-slate-600 hover:underline">
                    ← Volver al listado
                </Link>
            </div>
        </template>

        <form @submit.prevent="submit" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4 max-w-2xl">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nombre de la categoría *</label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="Ej. Camisetas, Pantalones, Vestidos, Calzado..."
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                />
                <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Descripción</label>
                <textarea
                    v-model="form.description"
                    rows="3"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                ></textarea>
                <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Imagen opcional</label>
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden">
                        <img v-if="previewUrl" :src="previewUrl" alt="" class="w-full h-full object-cover" />
                        <span v-else class="text-xs text-slate-400">Sin foto</span>
                    </div>
                    <div class="space-y-1">
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="onFileChange"
                            class="block text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-900 file:text-white file:text-xs cursor-pointer"
                        />
                        <button
                            v-if="previewUrl"
                            type="button"
                            @click="clearImage"
                            class="text-xs text-rose-600 underline cursor-pointer"
                        >
                            Quitar imagen
                        </button>
                    </div>
                </div>
                <p v-if="form.errors.image" class="mt-1 text-xs text-rose-600">{{ form.errors.image }}</p>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-amber-600" />
                    <span>Categoría activa y visible en el catálogo</span>
                </label>
            </div>

            <div class="pt-2 flex gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="py-2 px-5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer"
                >
                    {{ form.processing ? 'Guardando...' : 'Guardar categoría' }}
                </button>
                <Link
                    :href="route('admin.categories.index')"
                    class="py-2 px-4 rounded-lg border border-slate-300 text-slate-700 text-sm"
                >
                    Cancelar
                </Link>
            </div>
        </form>
    </AdminLayout>
</template>