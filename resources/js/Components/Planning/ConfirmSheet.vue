<script setup>
/* The confirmation, as a sheet from the bottom on phones. */
import { nextTick, onUnmounted, ref, watch } from 'vue';
import { answer, pending } from '@/Composables/useConfirm';
import { IconTrash, IconWarning } from '@/icons';

const dialog = ref(null);
const cancel = ref(null);

watch(pending, (value) => value && nextTick(() => {
    if (!dialog.value?.open) dialog.value?.showModal();
    // The safe answer is the one a stray Enter gives.
    cancel.value?.focus();
}), { immediate: true });

onUnmounted(() => answer(false));
</script>

<template>
    <Teleport to="body">
        <!-- A native dialog, so it opens above the sheet the delete button sits in. -->
        <dialog v-if="pending" ref="dialog" class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-transparent" @cancel.prevent="answer(false)">
            <div class="fixed inset-0 flex items-end justify-center bg-ivt-ink/50 p-3 font-invita text-ivt-ink backdrop-blur-sm sm:items-center" @click.self="answer(false)" @keydown.esc.stop.prevent="answer(false)">
                <div role="alertdialog" aria-modal="true" :aria-label="pending.title" class="pop w-full max-w-sm rounded-[32px] bg-white p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-center shadow-ivt-deep">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full" :class="pending.danger ? 'bg-danger-50 text-danger-600' : 'bg-primary/10 text-primary'">
                        <component :is="pending.danger ? IconTrash : IconWarning" class="h-7 w-7" />
                    </span>
                    <h2 class="mt-4 font-display text-[21px] font-extrabold leading-tight">{{ pending.title }}</h2>
                    <p v-if="pending.message" class="mt-2 text-[14px] leading-relaxed text-ivt-ink-soft">{{ pending.message }}</p>
                    <div class="mt-6 grid grid-cols-2 gap-2">
                        <button ref="cancel" type="button" class="pressable rounded-full bg-ivt-paper-2 py-3.5 text-sm font-bold" @click="answer(false)">Anulează</button>
                        <button type="button" class="pressable rounded-full py-3.5 text-sm font-bold text-white" :class="pending.danger ? 'bg-danger-600' : 'bg-primary'" @click="answer(true)">{{ pending.label }}</button>
                    </div>
                </div>
            </div>
        </dialog>
    </Teleport>
</template>

<style scoped>
.pop {
    animation: pop 220ms cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes pop {
    from {
        opacity: 0;
        transform: translateY(24px) scale(0.97);
    }
}
</style>
