<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import OfferProposal from '@/Components/QuoteRequests/OfferProposal.vue';
import { lei } from '@/Composables/useMoney';
import { IconCaretLeft, IconCheck, IconCircleNotch, IconMinus, IconStarFilled } from '@/icons';

const props = defineProps({
    quoteRequest: { type: Object, required: true },
    isAuthor: { type: Boolean, default: false },
    offers: { type: Array, default: () => [] },
});

const statuses = {
    sent: { label: 'Nouă', class: 'bg-primary/10 text-primary' },
    viewed: { label: 'În așteptare', class: 'bg-primary/10 text-primary' },
    accepted: { label: 'Acceptată', class: 'bg-success-100 text-success-700' },
    declined: { label: 'Refuzată', class: 'bg-danger-100 text-danger-700' },
    expired: { label: 'Expirată', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

const open = (offer) => ['sent', 'viewed'].includes(offer.status);
const live = (offer) => open(offer) || offer.status === 'accepted';

// Offers still on the table come first; the server already sorts by price.
const sorted = computed(() => [...props.offers].sort((a, b) => live(b) - live(a)));

// Refused and expired offers don't compete for "best price".
const contenders = computed(() => props.offers.filter(live));
const cheapest = computed(() => (contenders.value.length ? Math.min(...contenders.value.map((offer) => offer.price)) : null));
const spread = computed(() => (contenders.value.length > 1 ? Math.max(...contenders.value.map((offer) => offer.price)) - cheapest.value : 0));
const bestRating = computed(() => Math.max(0, ...contenders.value.map((offer) => offer.rating ?? 0)) || null);
const highestPrice = computed(() => Math.max(1, ...props.offers.map((offer) => offer.price)));

// Everything any of them includes, so a missing service stands out.
const services = computed(() => [...new Set(props.offers.flatMap((offer) => offer.includes))]);

const badges = (offer) => {
    if (contenders.value.length < 2 || !live(offer)) return [];

    return [
        offer.price === cheapest.value && { label: 'Cel mai mic preț', class: 'bg-ivt-accent-bright text-ivt-accent-ink' },
        offer.rating && offer.rating === bestRating.value && { label: 'Cel mai bine cotat', class: 'bg-primary text-white' },
    ].filter(Boolean);
};

const deposit = (offer) => (offer.deposit === null ? 'Nespecificat' : offer.deposit ? lei(offer.deposit) : 'Fără');

const rows = computed(() => [
    { label: 'Preț', value: (offer) => lei(offer.price), best: (offer) => live(offer) && offer.price === cheapest.value },
    { label: 'Rating', value: (offer) => (offer.rating ? `★ ${offer.rating} (${offer.reviews})` : '—'), best: (offer) => live(offer) && offer.rating && offer.rating === bestRating.value },
    { label: 'Avans', value: deposit },
    { label: 'Data', value: (offer) => offer.event_date || '—' },
    { label: 'Valabilă până', value: (offer) => offer.valid_until },
]);

// Phones: swipe cards or read everything side by side. Desktop shows both.
const view = ref('cards');

const track = ref(null);
const active = ref(0);
const cardOffset = (index) => track.value.children[index].offsetLeft - track.value.children[0].offsetLeft;
const onScroll = () => {
    const { scrollLeft, scrollWidth, clientWidth, children } = track.value;
    // The last card can't reach the start edge, so the end of the track selects it.
    if (scrollLeft + clientWidth >= scrollWidth - 8) {
        active.value = children.length - 1;
        return;
    }
    const distances = [...children].map((_, index) => Math.abs(cardOffset(index) - scrollLeft));
    active.value = distances.indexOf(Math.min(...distances));
};
const show = (index) => {
    active.value = index;
    track.value.scrollTo({ left: cardOffset(index), behavior: 'smooth' });
};

const toAccept = ref(null);
const busy = ref(false);
const accept = () => router.post(route('offers.accept', toAccept.value.id), {}, {
    preserveScroll: true,
    onStart: () => { busy.value = true; },
    onFinish: () => {
        busy.value = false;
        toAccept.value = null;
    },
});

const backHref = computed(() => (props.isAuthor ? route('quote-requests.show', props.quoteRequest.id) : route('planning.budget')));

const pageTitle = computed(() => (props.offers.length > 1 ? 'Compară ofertele' : props.offers.length === 1 ? 'Oferta primită' : 'Oferte'));
</script>

<template>
    <ClientLayout :title="pageTitle" full-bleed>
        <div class="mx-auto max-w-6xl px-4 pb-8 pt-4 sm:px-6 lg:px-8 lg:pt-8">
            <div class="flex items-center gap-3 lg:gap-4">
                <Link :href="backHref" class="hidden h-11 w-11 flex-none items-center justify-center rounded-full bg-white ring-1 ring-primary/20 transition-colors hover:text-primary lg:flex" aria-label="Înapoi"><IconCaretLeft class="h-4 w-4" /></Link>
                <div class="min-w-0">
                    <h1 class="font-display text-[26px] font-extrabold leading-tight tracking-tight lg:text-[30px]">{{ pageTitle }}</h1>
                    <p class="truncate text-[14px] text-ivt-ink-soft">{{ quoteRequest.title }}</p>
                </div>
            </div>

            <dl v-if="offers.length > 1" class="mt-4 grid grid-cols-3 gap-2 lg:max-w-2xl lg:gap-3">
                <div
                    v-for="(tile, index) in [
                        { label: 'De la', value: cheapest === null ? '—' : lei(cheapest) },
                        { label: 'Diferență', value: spread ? lei(spread) : '—' },
                        { label: 'Rating maxim', value: bestRating ? `★ ${bestRating}` : '—' },
                    ]"
                    :key="tile.label"
                    class="flex min-w-0 flex-col-reverse rounded-2xl px-3.5 py-3"
                    :class="index === 0 ? 'bg-gradient-to-br from-primary to-primary-bright text-white' : 'bg-white ring-1 ring-primary/15'"
                >
                    <dt class="truncate text-[11px] font-semibold uppercase tracking-wider" :class="index === 0 ? 'text-white/80' : 'text-ivt-ink-faint'">{{ tile.label }}</dt>
                    <dd class="truncate font-display text-[18px] font-extrabold tabular-nums">{{ tile.value }}</dd>
                </div>
            </dl>

            <div v-if="!offers.length" class="mt-4 rounded-[28px] bg-gradient-to-br from-primary/[0.1] via-primary/[0.04] to-white px-6 py-10 text-center ring-1 ring-primary/25 lg:mt-6">
                <p class="font-display text-[19px] font-bold">Nu există oferte de comparat</p>
                <Link :href="backHref" class="btn-brand pressable mt-4 px-6 py-3 text-sm">Înapoi</Link>
            </div>

            <template v-else>
                <div v-if="offers.length > 1" class="mt-4 grid grid-cols-2 gap-1 rounded-full bg-ivt-paper-2 p-1 lg:hidden" role="tablist">
                    <button
                        v-for="tab in [{ key: 'cards', label: `Oferte (${offers.length})` }, { key: 'table', label: 'Alăturat' }]"
                        :key="tab.key"
                        type="button"
                        role="tab"
                        :aria-selected="view === tab.key"
                        class="rounded-full py-2.5 text-[14px] font-semibold transition-colors"
                        :class="view === tab.key ? 'bg-white text-primary shadow-sm ring-1 ring-primary/15' : 'text-ivt-ink-soft'"
                        @click="view = tab.key; active = 0"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <section :class="view === 'cards' ? '' : 'hidden lg:block'">
                    <ul
                        ref="track"
                        class="mt-3 grid grid-cols-2 items-start gap-2.5 lg:mt-6 lg:grid-cols-3 lg:gap-4 xl:grid-cols-4"
                        @scroll.passive="onScroll"
                    >
                        <li
                            v-for="offer in sorted"
                            :key="offer.id"
                            class="app-rise flex min-w-0 flex-col overflow-hidden rounded-3xl bg-white ring-1"
                            :class="offer.status === 'accepted' ? 'ring-2 ring-primary bg-gradient-to-b from-primary/[0.08] to-white' : (live(offer) && contenders.length > 1 && offer.price === cheapest ? 'ring-2 ring-primary/60' : 'ring-primary/15')"
                        >
                            <div class="flex flex-1 flex-col p-3">
                                <Link :href="route('providers.show', offer.slug)" class="flex min-w-0 items-center gap-2">
                                    <span class="flex h-9 w-9 flex-none items-center justify-center overflow-hidden rounded-full bg-brand text-[14px] font-bold text-white">
                                        <img v-if="offer.logo_url" :src="offer.logo_url" alt="" class="h-full w-full object-cover" />
                                        <span v-else>{{ offer.company[0] }}</span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-[13px] font-bold leading-tight">{{ offer.company }}</span>
                                        <span class="flex items-center gap-0.5 text-[11.5px] text-ivt-ink-soft">
                                            <template v-if="offer.rating">
                                                <IconStarFilled class="h-3 w-3 text-ivt-accent-bright" />{{ offer.rating }} <span class="text-ivt-ink-faint">({{ offer.reviews }})</span>
                                            </template>
                                            <template v-else>Fără recenzii</template>
                                        </span>
                                    </span>
                                </Link>

                                <span class="mt-2 inline-flex w-fit rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="statuses[offer.status].class">{{ statuses[offer.status].label }}</span>

                                <div class="mt-2 rounded-2xl bg-gradient-to-br from-primary/[0.14] via-primary/[0.07] to-primary/[0.02] px-3 py-2.5 ring-1 ring-primary/15">
                                    <p class="font-display text-[22px] !font-extrabold leading-none tabular-nums text-primary">{{ lei(offer.price) }}</p>
                                    <template v-if="offers.length > 1">
                                        <div class="mt-2 h-1 overflow-hidden rounded-full bg-primary/10">
                                            <div class="h-full rounded-full bg-gradient-to-r from-primary to-ivt-blue" :style="{ width: `${(offer.price / highestPrice) * 100}%` }" />
                                        </div>
                                        <p v-if="live(offer) && contenders.length > 1" class="mt-1 text-[11px] leading-tight text-ivt-ink-soft">
                                            {{ offer.price === cheapest ? 'Cea mai accesibilă' : `+${lei(offer.price - cheapest)} față de minim` }}
                                        </p>
                                    </template>
                                </div>

                                <div v-if="badges(offer).length" class="mt-2 flex flex-wrap gap-1">
                                    <span v-for="badge in badges(offer)" :key="badge.label" class="rounded-full px-2 py-0.5 text-[10.5px] font-bold" :class="badge.class">{{ badge.label }}</span>
                                </div>

                                <dl class="mt-2 space-y-1">
                                    <div
                                        v-for="fact in [{ label: 'Avans', value: deposit(offer) }, { label: 'Data', value: offer.event_date || '—' }, { label: 'Valabilă până', value: offer.valid_until }]"
                                        :key="fact.label"
                                        class="flex items-baseline justify-between gap-2 rounded-xl bg-primary/[0.05] px-2.5 py-1.5"
                                    >
                                        <dt class="flex-none text-[11px] text-ivt-ink-faint">{{ fact.label }}</dt>
                                        <dd class="min-w-0 truncate text-right text-[12px] font-bold">{{ fact.value }}</dd>
                                    </div>
                                </dl>

                                <template v-if="services.length">
                                    <p class="mt-3 text-[11px] font-semibold text-ivt-ink-faint">Include {{ offer.includes.length }} din {{ services.length }}</p>
                                    <ul class="mt-1.5 space-y-1">
                                        <li v-for="service in services" :key="service" class="flex items-start gap-1.5 text-[12px] leading-snug" :class="offer.includes.includes(service) ? 'text-ivt-ink' : 'text-ivt-ink-faint line-through'">
                                            <IconCheck v-if="offer.includes.includes(service)" class="mt-0.5 h-3.5 w-3.5 flex-none text-success-500" />
                                            <IconMinus v-else class="mt-0.5 h-3.5 w-3.5 flex-none" />
                                            <span class="min-w-0 break-words">{{ service }}</span>
                                        </li>
                                    </ul>
                                </template>

                                <OfferProposal :offer="offer" :pdf="isAuthor" />

                                <p v-if="offer.message" class="mt-2 line-clamp-4 whitespace-pre-line break-words rounded-2xl rounded-tl-md bg-primary/[0.05] px-3 py-2 text-[12px] leading-relaxed">{{ offer.message }}</p>

                                <button v-if="isAuthor && open(offer)" type="button" class="btn-brand pressable mt-3 flex h-10 w-full !rounded-xl text-[13px] !font-bold" @click="toAccept = offer">
                                    <IconCheck class="h-4 w-4" /> Acceptă
                                </button>
                            </div>
                        </li>
                    </ul>
                </section>

                <section v-if="offers.length > 1" class="lg:mt-8 lg:block" :class="view === 'table' ? 'mt-4' : 'hidden'">
                    <h2 class="mb-4 hidden items-center gap-2 font-display text-[21px] font-bold lg:flex"><span class="h-5 w-1 rounded-full bg-primary" />Alăturat</h2>
                    <div class="overflow-x-auto rounded-[28px] bg-white ring-1 ring-primary/15">
                        <table class="w-full border-separate border-spacing-0 text-[13px]">
                            <thead>
                                <tr>
                                    <th class="sticky left-0 z-10 w-24 border-b border-ivt-line bg-white p-3"><span class="sr-only">Criteriu</span></th>
                                    <th v-for="offer in sorted" :key="offer.id" scope="col" class="min-w-[8.5rem] border-b border-ivt-line p-3 align-bottom">
                                        <span class="mx-auto flex h-10 w-10 items-center justify-center overflow-hidden rounded-full bg-brand text-[15px] font-bold text-white">
                                            <img v-if="offer.logo_url" :src="offer.logo_url" alt="" class="h-full w-full object-cover" />
                                            <span v-else>{{ offer.company[0] }}</span>
                                        </span>
                                        <span class="mt-1.5 line-clamp-2 text-[12.5px] font-bold leading-tight">{{ offer.company }}</span>
                                        <span class="mt-1.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="statuses[offer.status].class">{{ statuses[offer.status].label }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in rows" :key="row.label">
                                    <th scope="row" class="sticky left-0 z-10 border-b border-ivt-line bg-white p-3 text-left font-medium text-ivt-ink-faint">{{ row.label }}</th>
                                    <td v-for="offer in sorted" :key="offer.id" class="border-b border-ivt-line p-3 text-center font-bold tabular-nums" :class="contenders.length > 1 && row.best?.(offer) ? 'bg-primary/[0.1] text-primary' : ''">
                                        {{ row.value(offer) }}
                                    </td>
                                </tr>
                                <tr v-for="service in services" :key="service">
                                    <th scope="row" class="sticky left-0 z-10 max-w-[8rem] break-words border-b border-ivt-line bg-white p-3 text-left font-medium text-ivt-ink-soft">{{ service }}</th>
                                    <td v-for="offer in sorted" :key="offer.id" class="border-b border-ivt-line p-3 text-center">
                                        <IconCheck v-if="offer.includes.includes(service)" class="mx-auto h-5 w-5 text-success-500" aria-label="Inclus" />
                                        <IconMinus v-else class="mx-auto h-5 w-5 text-ivt-ink-faint/50" aria-label="Neinclus" />
                                    </td>
                                </tr>
                                <tr v-if="isAuthor && offers.some(open)">
                                    <td class="sticky left-0 z-10 bg-white p-3" />
                                    <td v-for="offer in sorted" :key="offer.id" class="p-3 text-center">
                                        <button v-if="open(offer)" type="button" class="btn-brand pressable px-4 py-2.5 text-[13px]" @click="toAccept = offer">Acceptă</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </div>

        <Sheet v-if="toAccept" :title="`Accepți oferta de ${lei(toAccept.price)}?`" @close="toAccept = null">
            <p class="text-[14px] leading-relaxed text-ivt-ink-soft">
                Alegi <span class="font-bold text-ivt-ink">{{ toAccept.company }}</span>. Celelalte oferte vor fi refuzate, iar furnizorul va fi notificat.
            </p>
            <button type="button" :disabled="busy" class="btn-brand pressable mt-5 flex h-12 w-full !rounded-2xl text-[14px] !font-bold" @click="accept">
                <IconCircleNotch v-if="busy" class="h-4 w-4 animate-spin" />
                <IconCheck v-else class="h-4 w-4" />
                Da, accept oferta
            </button>
            <button type="button" class="pressable mt-2 flex h-12 w-full items-center justify-center rounded-2xl text-[14px] font-semibold text-ivt-ink-soft ring-1 ring-ivt-line" @click="toAccept = null">Mă mai gândesc</button>
        </Sheet>
    </ClientLayout>
</template>
