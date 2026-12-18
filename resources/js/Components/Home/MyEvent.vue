<script setup>
/* The top of a client's home: their event, the way into organising it, and picks for it. */
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListingCard from '@/Components/Listing/Card.vue';
import { IconArrowRight, IconSparkle, IconCheckCircle } from '@/icons';

const props = defineProps({
    personal: { type: Object, required: true },
    favoriteListingIds: { type: Array, default: () => [] },
});

const event = computed(() => props.personal.event);

const solved = computed(() => props.personal.plan.filter((item) => item.status === 'booked').length);
const listingsFor = (slug) => route('listings.index', { categories: [slug] });
</script>

<template>
    <div class="mx-auto max-w-[1600px] space-y-6 px-4 pt-6 sm:px-6 lg:px-8">
        <!-- Not filled in yet, or left half way -->
        <Link v-if="!personal.completed" :href="route('my-event.edit')" class="pressable flex items-center gap-4 rounded-[28px] bg-gradient-to-br from-primary-deep to-primary p-5 text-white shadow-glow-primary">
            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-white/15"><IconSparkle class="h-6 w-6" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-display text-[19px] font-bold leading-tight">{{ event ? 'Termină de personalizat contul' : 'Spune-ne ce organizezi' }}</span>
                <span class="mt-0.5 block text-[13px] text-white/80">Câteva întrebări și îți arătăm ce ți se potrivește.</span>
            </span>
            <IconArrowRight class="h-5 w-5 flex-none" />
        </Link>

        <div v-if="event && event.is_past" class="rounded-[28px] bg-white p-5 shadow-ivt-soft">
            <p class="font-display text-[19px] font-bold">Evenimentul tău a trecut. Pregătești altul?</p>
            <Link :href="route('my-event.edit')" class="mt-3 inline-flex items-center gap-2 text-[13px] font-bold text-primary">Actualizează detaliile <IconArrowRight class="h-4 w-4" /></Link>
        </div>

        <section v-else-if="event" class="rounded-[28px] bg-gradient-to-br from-ivt-ink-2 to-ivt-ink p-5 text-white shadow-ivt-deep">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[12px] font-semibold uppercase tracking-widest text-white/60">Evenimentul tău</p>
                    <p class="mt-1 font-display text-[24px] font-bold leading-tight">{{ event.type_label || 'În pregătire' }}</p>
                    <p class="mt-1 text-[13px] text-white/70">{{ [event.date_label, event.county].filter(Boolean).join(' · ') }}</p>
                </div>
                <Link :href="route('my-event.edit')" class="flex-none rounded-full bg-white/10 px-3.5 py-2 text-[12px] font-bold ring-1 ring-white/20">Modifică</Link>
            </div>
            <p v-if="event.days_left !== null" class="mt-4">
                <span class="font-display text-[44px] font-extrabold leading-none text-ivt-accent-bright">{{ event.days_left }}</span>
                <span class="ml-2 text-[13px] text-white/70">{{ event.days_left === 1 ? 'zi rămasă' : 'zile rămase' }}</span>
            </p>
        </section>

        <Link :href="route('planning.checklist')" class="pressable group relative flex items-center gap-4 overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep via-primary to-ivt-blue p-5 text-white shadow-glow-primary">
            <span class="pointer-events-none absolute -right-10 -top-12 h-36 w-36 rounded-full bg-white/10 blur-2xl" />
            <span class="relative flex h-14 w-14 flex-none items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25"><IconCheckCircle class="h-7 w-7" /></span>
            <span class="relative min-w-0 flex-1">
                <span class="block font-display text-[20px] font-bold leading-tight">Organizare</span>
                <span class="mt-0.5 block text-[13px] text-white/80">{{ personal.plan.length ? `${solved} din ${personal.plan.length} servicii rezolvate` : 'Checklist, buget și invitați' }}</span>
                <span v-if="personal.plan.length" class="mt-2.5 block h-1.5 overflow-hidden rounded-full bg-white/20">
                    <span class="block h-full rounded-full bg-ivt-accent-bright transition-all" :style="{ width: Math.round((solved / personal.plan.length) * 100) + '%' }" />
                </span>
            </span>
            <span class="relative flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white text-primary transition-transform group-hover:translate-x-0.5"><IconArrowRight class="h-5 w-5" /></span>
        </Link>

        <section v-for="section in personal.sections" :key="section.slug">
            <div class="mb-3 flex items-end justify-between gap-3">
                <h2 class="font-display text-[22px] font-bold tracking-tight">{{ section.name }} pentru tine</h2>
                <Link :href="listingsFor(section.slug)" class="flex-none text-[13px] font-bold text-primary">Vezi toate →</Link>
            </div>
            <!-- A scrolling row clips what leaves it: the padding makes room for the hover lift and shadow. -->
            <div class="scroll-row -mb-6 -mt-3 !pb-8 !pt-3">
                <ListingCard
                    v-for="listing in section.listings"
                    :key="listing.id"
                    :listing="listing"
                    :favorited="favoriteListingIds.includes(listing.id)"
                    show-favorite
                    class="w-[54%] max-w-[220px] flex-none"
                />
            </div>
        </section>
    </div>
</template>
