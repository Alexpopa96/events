<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconCaretLeft, IconCaretRight, IconCheckCircle, IconX } from '@/icons';
import Modal from '@/Components/Modal.vue';
import Button from '@/Components/Provider/Ui/Button.vue';

/* Picking the day to promote: busy and already promoted days can't be chosen. */
const props = defineProps({
    show: Boolean,
    listingId: Number,
    listingTitle: String,
    price: Number,
    simulated: Boolean,
    // 'YYYY-MM-DD' lists for this listing.
    busyDates: { type: Array, default: () => [] },
    promotedDates: { type: Array, default: () => [] },
    // Preselected when the modal opens.
    day: { type: String, default: null },
    today: String,
});

const emit = defineEmits(['close']);

const WEEKDAYS = ['L', 'Ma', 'Mi', 'J', 'V', 'S', 'D'];
const pad = (value) => String(value).padStart(2, '0');
const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const fromIso = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d); };
const format = (iso, options) => fromIso(iso).toLocaleDateString('ro-RO', options);
const monthStart = (iso) => { const date = fromIso(iso); return new Date(date.getFullYear(), date.getMonth(), 1); };

const form = useForm({ listing_id: null, date: '' });
const cursor = ref(monthStart(props.today));

const busy = computed(() => new Set(props.busyDates));
const promoted = computed(() => new Set(props.promotedDates));

// Same horizon as the server accepts.
const lastIso = computed(() => {
    const date = fromIso(props.today);
    date.setMonth(date.getMonth() + 18);
    return toIso(date);
});

const free = (iso) => iso >= props.today && iso <= lastIso.value && !busy.value.has(iso) && !promoted.value.has(iso);

watch(() => props.show, (show) => {
    if (!show) return;
    form.clearErrors();
    form.date = props.day && free(props.day) ? props.day : '';
    cursor.value = monthStart(form.date || props.today);
});

const monthLabel = computed(() => cursor.value.toLocaleDateString('ro-RO', { month: 'long', year: 'numeric' }));
const canGoPrev = computed(() => cursor.value > monthStart(props.today));
const canGoNext = computed(() => cursor.value < monthStart(lastIso.value));
const shift = (step) => { cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + step, 1); };

const cells = computed(() => {
    const first = cursor.value;
    const offset = (first.getDay() + 6) % 7; // Monday first
    const count = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();

    return [
        ...Array(offset).fill(null),
        ...Array.from({ length: count }, (_, index) => {
            const date = new Date(first.getFullYear(), first.getMonth(), index + 1);
            const iso = toIso(date);
            return { iso, day: index + 1, free: free(iso), busy: busy.value.has(iso), promoted: promoted.value.has(iso), weekend: [0, 6].includes(date.getDay()) };
        }),
    ];
});

// The days clients book most are the ones worth a shortcut.
const nextSaturdays = computed(() => {
    const date = fromIso(props.today);
    date.setDate(date.getDate() + ((6 - date.getDay() + 7) % 7));
    const found = [];

    for (let week = 0; week < 52 && found.length < 4; week++, date.setDate(date.getDate() + 7)) {
        const iso = toIso(date);
        if (free(iso)) found.push(iso);
    }

    return found;
});

const pick = (iso) => {
    form.date = iso;
    form.clearErrors();
    cursor.value = monthStart(iso);
};

const submit = () => {
    form.listing_id = props.listingId;
    form.post(route('provider.promotions.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div role="dialog" aria-modal="true" aria-labelledby="promote-day-title">
            <div class="flex items-start justify-between gap-3 bg-brand px-5 py-4 text-white">
                <div class="min-w-0">
                    <h2 id="promote-day-title" class="font-display text-lg !text-white">Promovează o zi liberă</h2>
                    <p class="truncate text-sm text-white/80">{{ listingTitle }}</p>
                </div>
                <button type="button" class="grid h-8 w-8 flex-none place-items-center rounded-full bg-white/15 transition-colors hover:bg-white/25" aria-label="Închide" @click="emit('close')">
                    <IconX class="h-4 w-4" />
                </button>
            </div>

            <div class="p-5">
                <div v-if="nextSaturdays.length" class="mb-4">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">Următoarele sâmbete libere</p>
                    <div class="grid grid-cols-4 gap-2">
                        <button
                            v-for="iso in nextSaturdays"
                            :key="iso"
                            type="button"
                            :aria-pressed="form.date === iso"
                            class="rounded-xl border py-2 text-center transition-colors"
                            :class="form.date === iso ? 'border-primary bg-primary text-white' : 'border-ivt-line text-ivt-ink hover:border-primary/40 hover:bg-primary/5'"
                            @click="pick(iso)"
                        >
                            <span class="block font-display text-lg font-semibold leading-none tabular-nums">{{ fromIso(iso).getDate() }}</span>
                            <span class="mt-1 block text-[11px] font-semibold uppercase">{{ format(iso, { month: 'short' }) }}</span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <button type="button" :disabled="!canGoPrev" class="grid h-9 w-9 place-items-center rounded-full text-ivt-ink transition-colors hover:bg-ivt-paper-2 disabled:opacity-30" aria-label="Luna anterioară" @click="shift(-1)">
                        <IconCaretLeft class="h-4 w-4" />
                    </button>
                    <p class="font-display text-base capitalize text-ivt-ink">{{ monthLabel }}</p>
                    <button type="button" :disabled="!canGoNext" class="grid h-9 w-9 place-items-center rounded-full text-ivt-ink transition-colors hover:bg-ivt-paper-2 disabled:opacity-30" aria-label="Luna următoare" @click="shift(1)">
                        <IconCaretRight class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-2 grid grid-cols-7 text-center text-[11px] font-semibold text-ivt-ink-faint">
                    <span v-for="weekday in WEEKDAYS" :key="weekday" class="py-1">{{ weekday }}</span>
                </div>
                <!-- Always six rows high, so the button below doesn't jump between months. -->
                <div class="grid min-h-[15.5rem] grid-cols-7 content-start gap-y-0.5">
                    <template v-for="(cell, index) in cells" :key="index">
                        <span v-if="!cell" />
                        <button
                            v-else
                            type="button"
                            :disabled="!cell.free"
                            :aria-pressed="form.date === cell.iso"
                            :aria-label="format(cell.iso, { day: 'numeric', month: 'long' }) + (cell.busy ? ', ocupată' : cell.promoted ? ', deja promovată' : '')"
                            class="relative mx-auto grid h-10 w-10 place-items-center rounded-full text-sm tabular-nums transition-colors"
                            :class="form.date === cell.iso
                                ? 'bg-primary font-semibold text-white shadow-sm shadow-primary/30'
                                : cell.promoted
                                    ? 'bg-primary/10 font-semibold text-primary'
                                    : cell.busy
                                        ? 'text-ivt-ink-faint line-through'
                                        : cell.free
                                            ? ['hover:bg-ivt-paper-2', cell.weekend ? 'font-semibold text-primary' : 'text-ivt-ink']
                                            : 'text-ivt-ink-faint/50'"
                            @click="pick(cell.iso)"
                        >
                            {{ cell.day }}
                            <IconCheckCircle v-if="cell.promoted" class="absolute -right-0.5 -top-0.5 h-3.5 w-3.5" />
                        </button>
                    </template>
                </div>

                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-ivt-ink-soft">
                    <span class="line-through">Ocupată</span>
                    <span class="flex items-center gap-1 text-primary"><IconCheckCircle class="h-3.5 w-3.5" /> Deja promovată</span>
                </div>
            </div>

            <div class="border-t border-ivt-line bg-ivt-paper-2/50 px-5 py-4">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <p class="min-w-0 text-sm font-semibold capitalize text-ivt-ink">
                        {{ form.date ? format(form.date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : 'Alege o zi' }}
                    </p>
                    <p class="flex-none font-display text-xl font-semibold tabular-nums text-primary">{{ price.toLocaleString('ro-RO') }} lei</p>
                </div>
                <p v-if="form.errors.date || form.errors.listing_id" class="mb-3 text-sm text-danger-600" role="alert">{{ form.errors.date || form.errors.listing_id }}</p>
                <Button block size="lg" :disabled="!form.date" :loading="form.processing" @click="submit">{{ simulated ? 'Plătește și promovează' : 'Trimite cererea' }}</Button>
                <p class="mt-2 text-center text-xs text-ivt-ink-faint">TVA inclus. Dacă ocupi ziua între timp, promovarea se oprește și suma nu se returnează.</p>
            </div>
        </div>
    </Modal>
</template>
