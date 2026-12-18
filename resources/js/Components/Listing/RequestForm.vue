<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { IconX, IconUsers, IconPhone, IconPaperPlaneTilt, IconCircleNotch, IconWarning, IconCheck } from '@/icons';

const props = defineProps({
    // Services the request can be about: [{ slug, title }].
    listings: { type: Array, required: true },
    providerName: { type: String, required: true },
    eventTypes: { type: Array, default: () => [] },
    unavailableDates: { type: Array, default: () => [] },
    buttonClass: { type: String, default: 'btn-brand h-12 w-full text-sm' },
    label: { type: String, default: 'Trimite o cerere' },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const allowed = computed(() => !user.value || page.props.auth.can.submitQuoteRequest);

const open = ref(false);

// The event picked in the switcher: its type, date and guests are already known.
const selectedEvent = computed(() => page.props.myEvents?.items.find((event) => event.id === page.props.myEvents.currentId));
const knownType = (event) => (props.eventTypes.some((type) => type.value === event?.type) ? event.type : '');

const form = useForm({
    listing: props.listings[0]?.slug,
    phone: user.value?.phone ?? '',
    event_type: knownType(selectedEvent.value),
    event_date: selectedEvent.value?.event_date ?? '',
    guest_count: selectedEvent.value?.guest_count ?? '',
    message: '',
});

const prefill = () => {
    const event = selectedEvent.value;
    if (!event) return;
    form.event_type = knownType(event);
    form.event_date = event.event_date ?? '';
    form.guest_count = event.guest_count ?? '';
};
watch(() => selectedEvent.value?.id, prefill);

// The fields are under 16px here, so iOS would zoom on focus. Capping the scale while
// the modal is open stops that; Android is left alone, as the cap would block pinching.
const isIos = typeof navigator !== 'undefined' && /iPad|iPhone|iPod/.test(navigator.userAgent);
let viewportBefore = null;
const restoreViewport = () => {
    if (viewportBefore === null) return;
    document.querySelector('meta[name="viewport"]').content = viewportBefore;
    viewportBefore = null;
};
watch(open, (isOpen) => {
    if (!isOpen) return restoreViewport();
    if (!isIos) return;
    const meta = document.querySelector('meta[name="viewport"]');
    viewportBefore = meta.content;
    meta.content = `${viewportBefore}, maximum-scale=1`;
});
onBeforeUnmount(restoreViewport);

const tomorrow = new Date(Date.now() + 86400000);
const dateIsBusy = computed(() => props.unavailableDates.includes(form.event_date));

const submit = () => {
    form.transform(({ listing, ...data }) => data).post(route('listings.request-quote', form.listing), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset('message');
        },
    });
};

const field = 'w-full rounded-2xl border-transparent bg-ivt-paper-2 px-4 py-3 text-[15px] text-ivt-ink transition-colors max-sm:!text-[15px] placeholder:text-ivt-ink-faint focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/10';
const labelClass = 'mb-1.5 block text-[13px] font-semibold text-ivt-ink';

const toggleType = (value) => (form.event_type = form.event_type === value ? '' : value);
</script>

<template>
    <template v-if="allowed && listings.length">
        <Link v-if="!user" href="/login" :class="buttonClass">{{ label }}</Link>
        <button v-else type="button" :class="buttonClass" @click="open = true">{{ label }}</button>

        <Modal :show="open" max-width="lg" @close="open = false">
            <form class="flex max-h-[calc(100dvh-3rem)] flex-col whitespace-normal text-left font-invita" @submit.prevent="submit">
                <header class="relative flex-none overflow-hidden bg-gradient-to-br from-primary-deep via-primary to-ivt-blue px-6 pb-5 pt-6">
                    <div class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full border-[22px] border-white/[0.08]" />
                    <div class="relative flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="font-display text-[22px] !font-bold leading-tight !text-white">Trimite o cerere</h2>
                            <p class="mt-1 text-[13px] text-white/80">Ajunge doar la <b class="font-semibold text-white">{{ providerName }}</b>.</p>
                        </div>
                        <button type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white/15 text-white transition-colors hover:bg-white/25" aria-label="Închide" @click="open = false">
                            <IconX class="h-4 w-4" />
                        </button>
                    </div>
                </header>

                <div class="grid min-h-0 flex-1 gap-x-4 gap-y-5 overflow-y-auto px-6 py-5 sm:grid-cols-2">
                    <div v-if="listings.length > 1" class="sm:col-span-2">
                        <label for="request-listing" :class="labelClass">Pentru serviciul</label>
                        <select id="request-listing" v-model="form.listing" :class="field">
                            <option v-for="listing in listings" :key="listing.slug" :value="listing.slug">{{ listing.title }}</option>
                        </select>
                    </div>

                    <fieldset v-if="eventTypes.length" class="min-w-0 sm:col-span-2">
                        <legend :class="labelClass">Tip eveniment <span class="font-normal text-ivt-ink-faint">(opțional)</span></legend>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="type in eventTypes"
                                :key="type.value"
                                type="button"
                                :aria-pressed="form.event_type === type.value"
                                class="pressable inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-[13px] font-semibold transition-colors"
                                :class="form.event_type === type.value ? 'bg-primary text-white shadow-sm shadow-primary/25' : 'bg-ivt-paper-2 text-ivt-ink-soft hover:text-primary'"
                                @click="toggleType(type.value)"
                            >
                                <IconCheck v-if="form.event_type === type.value" class="h-3.5 w-3.5" />
                                {{ type.label }}
                            </button>
                        </div>
                        <InputError class="mt-1.5" :message="form.errors.event_type" />
                    </fieldset>

                    <div class="min-w-0">
                        <label for="request-date" :class="labelClass">Data evenimentului</label>
                        <DatePickerModal
                            id="request-date"
                            v-model="form.event_date"
                            title="Data evenimentului"
                            placeholder="Alege data"
                            :min-date="tomorrow"
                            :busy-dates="unavailableDates"
                            :button-class="[field, 'border']"
                        />
                        <p v-if="dateIsBusy" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-danger-700">
                            <IconWarning class="h-3.5 w-3.5 flex-none" /> Furnizorul apare ocupat în această dată.
                        </p>
                        <InputError class="mt-1.5" :message="form.errors.event_date" />
                    </div>

                    <div class="min-w-0">
                        <label for="request-guests" :class="labelClass">Număr de invitați</label>
                        <div class="relative">
                            <IconUsers class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-primary" />
                            <input id="request-guests" v-model="form.guest_count" type="text" maxlength="50" :class="[field, 'pl-11']" placeholder="ex. 120 sau 100 - 200">
                        </div>
                        <InputError class="mt-1.5" :message="form.errors.guest_count" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="request-phone" :class="labelClass">Telefon</label>
                        <div class="relative">
                            <IconPhone class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-primary" />
                            <input id="request-phone" v-model="form.phone" type="tel" autocomplete="tel" required :class="[field, 'pl-11']" placeholder="07xx xxx xxx">
                        </div>
                        <InputError class="mt-1.5" :message="form.errors.phone" />
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-baseline justify-between gap-3">
                            <label for="request-message" :class="labelClass">Mesaj</label>
                            <span class="text-[11px] tabular-nums text-ivt-ink-faint">{{ form.message.length }} / 2000</span>
                        </div>
                        <textarea id="request-message" v-model="form.message" rows="4" maxlength="2000" required :class="[field, 'resize-none']" placeholder="Spune-i ce îți dorești pentru eveniment." />
                        <InputError class="mt-1.5" :message="form.errors.message" />
                    </div>
                </div>

                <footer class="flex-none border-t border-ivt-line px-6 py-4">
                    <button type="submit" class="btn-brand flex h-12 w-full items-center justify-center gap-2 text-sm" :disabled="form.processing">
                        <IconCircleNotch v-if="form.processing" class="h-4 w-4 animate-spin" />
                        <IconPaperPlaneTilt v-else class="h-4 w-4" />
                        {{ form.processing ? 'Se trimite…' : 'Trimite cererea' }}
                    </button>
                </footer>
            </form>
        </Modal>
    </template>
</template>
