<script setup>
/* A bottom sheet on phones, a centred dialog on wider screens. */
import { onMounted, onUnmounted, ref } from 'vue';
import { IconX } from '@/icons';

defineProps({ title: { type: String, required: true } });
const emit = defineEmits(['close']);

// Closing animates out first; the parent hears about it once the sheet is gone.
const shown = ref(true);
const close = () => { shown.value = false; };

const onKeydown = (event) => event.key === 'Escape' && close();
let overflow;
onMounted(() => {
    overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKeydown);
});
onUnmounted(() => {
    document.body.style.overflow = overflow;
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="sheet" appear @after-leave="emit('close')">
        <div v-if="shown" class="fixed inset-0 z-[70] flex items-end justify-center bg-ivt-ink/50 font-invita text-ivt-ink sm:items-center" @click.self="close">
            <div role="dialog" aria-modal="true" :aria-label="title" class="sheet-box max-h-[88dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:rounded-[28px]">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-display text-[20px] font-bold">{{ title }}</h2>
                    <button type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-paper-2" aria-label="Închide" @click="close"><IconX class="h-4 w-4" /></button>
                </div>
                <slot />
            </div>
        </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.sheet-enter-active,
.sheet-leave-active {
    transition: opacity 0.25s ease;
}
.sheet-enter-active .sheet-box,
.sheet-leave-active .sheet-box {
    transition: transform 0.32s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.sheet-enter-from,
.sheet-leave-to {
    opacity: 0;
}
/* Slides up from the bottom on phones, pops in the middle on wider screens. */
.sheet-enter-from .sheet-box,
.sheet-leave-to .sheet-box {
    transform: translateY(100%);
}
@media (min-width: 640px) {
    .sheet-enter-from .sheet-box,
    .sheet-leave-to .sheet-box {
        transform: translateY(12px) scale(0.96);
    }
}
@media (prefers-reduced-motion: reduce) {
    .sheet-enter-active .sheet-box,
    .sheet-leave-active .sheet-box {
        transition: none;
    }
}
</style>
