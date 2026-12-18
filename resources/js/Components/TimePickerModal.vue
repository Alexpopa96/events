<script setup>
/* The time counterpart of DatePickerModal: hour, then minutes, in the same kind of dialog. */
import { nextTick, ref, watch } from 'vue';
import { IconCaretDown, IconClock, IconX } from '@/icons';

defineProps({
    id: { type: String, default: undefined },
    title: { type: String, default: 'Alege ora' },
    placeholder: { type: String, default: 'Ora' },
    buttonClass: { type: [String, Array, Object], default: '' },
});

// 'HH:MM' string, or '' when empty.
const model = defineModel({ type: String, default: '' });

const pad = (n) => String(n).padStart(2, '0');
// Events start during the day or in the evening, so the list begins in the morning and ends after midnight.
const HOURS = Array.from({ length: 24 }, (_, i) => pad((i + 8) % 24));
const MINUTES = Array.from({ length: 12 }, (_, i) => pad(i * 5));

const open = ref(false);
const hour = ref('');
const dialog = ref(null);
const panel = ref(null);
let previousOverflow = '';

function openPicker() {
    hour.value = model.value.split(':')[0] ?? '';
    open.value = true;
}

function pickHour(value) {
    hour.value = value;
    // The full hour is the usual choice; the minutes below change it.
    model.value = `${value}:${model.value.split(':')[1] ?? '00'}`;
}

function pickMinute(value) {
    model.value = `${hour.value}:${value}`;
    open.value = false;
}

function clear() {
    model.value = '';
    open.value = false;
}

watch(open, (isOpen) => {
    if (!isOpen) {
        document.body.style.overflow = previousOverflow;
        return;
    }
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    nextTick(() => {
        if (!dialog.value?.open) dialog.value?.showModal();
        panel.value?.focus();
    });
});
</script>

<template>
    <div class="relative">
        <IconClock class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-primary" />
        <button :id="id" type="button" aria-haspopup="dialog" class="flex w-full items-center justify-between gap-2 pl-11 text-left" :class="buttonClass" @click="openPicker">
            <span class="truncate" :class="model ? '' : 'text-ivt-ink-faint'">{{ model || placeholder }}</span>
            <IconCaretDown class="h-4 w-4 shrink-0 text-ivt-ink-faint" />
        </button>
    </div>

    <Teleport to="body">
        <!-- A native dialog, so it opens above the sheet or modal it is used in. -->
        <dialog v-if="open" ref="dialog" class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-transparent" @cancel.prevent="open = false">
            <div class="fixed inset-0 flex items-start justify-center px-4 pt-[9vh]" @keydown.esc.stop.prevent="open = false">
                <div class="absolute inset-0 bg-ivt-ink/40 backdrop-blur-sm" @click="open = false" />

                <div ref="panel" role="dialog" aria-modal="true" :aria-label="title" tabindex="-1" class="relative w-full max-w-sm overflow-hidden rounded-3xl bg-white font-invita shadow-ivt-deep outline-none">
                    <div class="flex items-center justify-between gap-3 px-5 pt-5">
                        <h2 class="text-[17px] font-semibold tracking-tight text-ivt-ink">{{ title }}</h2>
                        <button type="button" class="grid h-8 w-8 place-items-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft" aria-label="Închide" @click="open = false"><IconX class="h-4 w-4" /></button>
                    </div>

                    <div class="max-h-[60dvh] overflow-y-auto px-4 pb-4 pt-3">
                        <p class="pb-1.5 text-[11.5px] font-bold uppercase tracking-wide text-ivt-ink-faint">Ora</p>
                        <div class="grid grid-cols-6 gap-1">
                            <button v-for="value in HOURS" :key="value" type="button" class="h-11 rounded-xl text-[14px] tabular-nums" :class="value === hour ? 'bg-primary font-semibold text-white' : 'bg-ivt-paper-2 text-ivt-ink'" :aria-pressed="value === hour" @click="pickHour(value)">{{ value }}</button>
                        </div>
                        <p class="pb-1.5 pt-4 text-[11.5px] font-bold uppercase tracking-wide text-ivt-ink-faint">Minute</p>
                        <div class="grid grid-cols-6 gap-1">
                            <button v-for="value in MINUTES" :key="value" type="button" :disabled="!hour" class="h-11 rounded-xl text-[14px] tabular-nums disabled:opacity-40" :class="model === `${hour}:${value}` ? 'bg-primary font-semibold text-white' : 'bg-ivt-paper-2 text-ivt-ink'" @click="pickMinute(value)">:{{ value }}</button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-ivt-line bg-ivt-paper-2/60 px-5 py-2.5 text-[12.5px]">
                        <button type="button" class="font-semibold text-ivt-ink-soft disabled:opacity-40" :disabled="!model" @click="clear">Șterge ora</button>
                        <button type="button" class="font-semibold text-primary" @click="open = false">Gata</button>
                    </div>
                </div>
            </div>
        </dialog>
    </Teleport>
</template>
