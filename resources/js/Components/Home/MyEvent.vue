<script setup>
/* The top of a client's home: their event, what is left to find, and picks for it. */
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ListingCard from '@/Components/Listing/Card.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { IconArrowRight, IconSparkle } from '@/icons';

const props = defineProps({
    personal: { type: Object, required: true },
    favoriteListingIds: { type: Array, default: () => [] },
});

const event = computed(() => props.personal.event);

const statuses = {
    todo: { label: 'De căutat', tone: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    favorite: { label: 'La favorite', tone: 'bg-primary/10 text-primary' },
    requested: { label: 'Ofertă cerută', tone: 'bg-ivt-blue/10 text-ivt-blue' },
    talking: { label: 'În discuții', tone: 'bg-ivt-accent-bright/20 text-ivt-accent-ink' },
    booked: { label: 'Rezolvat ✓', tone: 'bg-ivt-teal/10 text-ivt-teal' },
};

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

        <section v-if="personal.plan.length">
            <div class="mb-3 flex items-end justify-between gap-3">
                <h2 class="font-display text-[22px] font-bold tracking-tight">Planul tău</h2>
                <span class="text-[13px] font-semibold text-ivt-ink-faint">{{ solved }} din {{ personal.plan.length }} rezolvate</span>
            </div>
            <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="item in personal.plan" :key="item.id">
                    <Link :href="listingsFor(item.slug)" class="pressable flex items-center gap-3 rounded-3xl bg-white p-3 shadow-ivt-soft">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary">
                            <component :is="categoryIcon(item.slug)" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0 flex-1 truncate text-[14px] font-bold">{{ item.name }}</span>
                        <span class="flex-none rounded-full px-2.5 py-1 text-[11px] font-bold" :class="statuses[item.status].tone">{{ statuses[item.status].label }}</span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-for="section in personal.sections" :key="section.slug">
            <div class="mb-3 flex items-end justify-between gap-3">
                <h2 class="font-display text-[22px] font-bold tracking-tight">{{ section.name }} pentru tine</h2>
                <Link :href="listingsFor(section.slug)" class="flex-none text-[13px] font-bold text-primary">Vezi toate →</Link>
            </div>
            <div class="scroll-row">
                <ListingCard
                    v-for="listing in section.listings"
                    :key="listing.id"
                    :listing="listing"
                    :favorited="favoriteListingIds.includes(listing.id)"
                    show-favorite
                    class="w-[72%] max-w-[300px] flex-none"
                />
            </div>
        </section>
    </div>
</template>
