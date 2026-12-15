<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    customToast: { type: Object, default: null },
});

const emit = defineEmits(['close']);
const page = usePage();
const visible = ref(false);
let timer = null;

const activeToast = computed(() => {
    if (props.customToast?.message) {
        return {
            type: props.customToast.type || 'success',
            message: props.customToast.message,
        };
    }
    if (page.props.flash?.success) {
        return { type: 'success', message: page.props.flash.success };
    }
    if (page.props.flash?.error) {
        return { type: 'error', message: page.props.flash.error };
    }
    return null;
});

const triggerShow = () => {
    if (!activeToast.value?.message) {
        visible.value = false;
        return;
    }
    visible.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => {
        visible.value = false;
        emit('close');
    }, 3800);
};

watch(activeToast, triggerShow, { immediate: true, deep: true });

const dismiss = () => {
    visible.value = false;
    clearTimeout(timer);
    emit('close');
};

const stylesByType = {
    success: 'bg-stone-950 text-white border-emerald-500/70 ring-emerald-500/20',
    error: 'bg-rose-950 text-white border-rose-500/70 ring-rose-500/20',
    info: 'bg-stone-900 text-amber-100 border-amber-400/60 ring-amber-400/20',
};

const badgeByType = {
    success: 'bg-emerald-500 text-stone-950',
    error: 'bg-rose-500 text-white',
    info: 'bg-amber-400 text-stone-950',
};
</script>

<template>
    <Transition
        enter-active-class="transform ease-out duration-250 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-3"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="visible && activeToast"
            role="status"
            aria-live="polite"
            class="fixed top-5 right-5 z-[70] max-w-sm w-full rounded-2xl border px-4 py-3.5 shadow-2xl ring-4 flex items-start gap-3"
            :class="stylesByType[activeToast.type] || stylesByType.success"
        >
            <span
                class="w-5 h-5 rounded-full text-[11px] font-black flex items-center justify-center shrink-0 mt-0.5"
                :class="badgeByType[activeToast.type] || badgeByType.success"
            >
                {{ activeToast.type === 'error' ? '!' : '✓' }}
            </span>

            <p class="text-xs font-medium leading-relaxed flex-1">
                {{ activeToast.message }}
            </p>

            <button
                type="button"
                @click="dismiss"
                class="text-stone-400 hover:text-white text-xs font-bold px-1 cursor-pointer"
                aria-label="Cerrar notificación"
            >
                ✕
            </button>
        </div>
    </Transition>
</template>