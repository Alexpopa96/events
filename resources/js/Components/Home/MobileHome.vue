<script setup>
/* The phone/tablet home screen: search, category launcher, featured posters. */
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { IconArrowRight, IconChats, IconMagnifyingGlass, IconMapPin, IconMegaphone, IconScale, IconSquaresFour } from '@/icons';
import AppHero from '@/Components/App/AppHero.vue';
import ListingCard from '@/Components/Listing/Card.vue';
import MyEvent from '@/Components/Home/MyEvent.vue';
import SearchModalField from '@/Components/Home/SearchModalField.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    listings: { type: Array, default: () => [] },
    favoriteListingIds: { type: Array, default: () => [] },
    categoryOptions: { type: Array, default: () => [] },
    countyOptions: { type: Array, default: () => [] },
    personal: { type: Object, default: null },
});

const searchCategory = defineModel('searchCategory', { default: '' });
const searchCountyId = defineModel('searchCountyId', { default: '' });

defineEmits(['search']);

const page = usePage();
const user = computed(() => page.props.auth.user);
const isProvider = computed(() => !!page.props.auth.isProvider);
const firstName = computed(() => (user.value?.name || '').split(' ')[0]);
const quoteHref = computed(() => (page.props.auth.can?.submitQuoteRequest ? route('quote-requests.create') : '/register/client'));

// Seven tiles plus "Toate" make two tidy rows.
const launcher = computed(() => [...props.categories].sort((a, b) => b.listings_count - a.listings_count).slice(0, 7));

const tiles = [
    'bg-gradient-to-br from-primary to-primary-bright',
    'bg-gradient-to-br from-ivt-blue to-ivt-blue-bright',
    'bg-gradient-to-br from-ivt-teal to-ivt-teal-light',
    'bg-gradient-to-br from-ivt-accent to-ivt-accent-bright',
];

const steps = [
    { icon: IconMagnifyingGlass, title: 'Cauți', text: 'după categorie, oraș și buget' },
    { icon: IconScale, title: 'Compari', text: 'poze, prețuri și recenzii' },
    { icon: IconChats, title: 'Contactezi', text: 'direct, fără comisioane' },
];
</script>

<template>
    <div class="lg:hidden">
        <AppHero>
            <template #top>
                <p class="mb-4 inline-flex rounded-full bg-white/10 px-3.5 py-1.5 text-[13px] font-semibold text-white ring-1 ring-white/20">{{ user ? `Bună, ${firstName}! 👋` : 'Furnizori pentru evenimente' }}</p>
                <h1 class="font-display text-[48px] !font-extrabold leading-[1.02] !tracking-[-0.035em] text-white">
                    Ce pregătim <span class="block text-ivt-accent-bright">azi?</span>
                </h1>
            </template>

            <form class="flex flex-col divide-y divide-ivt-line rounded-[28px] bg-white p-3 shadow-ivt-deep" @submit.prevent="$emit('search')">
                <SearchModalField
                    v-model="searchCategory"
                    label="Serviciu"
                    placeholder="Toate categoriile"
                    title="Alege categoria"
                    search-placeholder="Caută o categorie…"
                    :icon="IconSquaresFour"
                    :options="categoryOptions"
                />
                <SearchModalField
                    v-model="searchCountyId"
                    label="Locație"
                    placeholder="Toate locațiile"
                    title="Alege județul"
                    search-placeholder="Caută un județ…"
                    :icon="IconMapPin"
                    :options="countyOptions"
                />
                <div class="!border-t-0 pt-1">
                    <button type="submit" class="btn-brand pressable w-full rounded-[18px] py-4 text-[15px] font-bold">
                        <IconMagnifyingGlass class="h-5 w-5" /> Caută furnizori
                    </button>
                </div>
            </form>
        </AppHero>

        <MyEvent v-if="personal" :personal="personal" :favorite-listing-ids="favoriteListingIds" />

        <!-- Category launcher -->
        <nav class="mx-auto grid max-w-3xl grid-cols-4 gap-x-2 gap-y-4 px-3 pt-8 sm:px-6" aria-label="Categorii">
            <Link v-for="(category, index) in launcher" :key="category.id" :href="route('categories.show', category.slug)" class="pressable flex min-w-0 flex-col items-center gap-2 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-[22px] text-white shadow-ivt-soft" :class="tiles[index % tiles.length]">
                    <component :is="categoryIcon(category.slug)" class="h-7 w-7" stroke-width="1.6" />
                </span>
                <span class="line-clamp-2 w-full break-words text-[12px] font-semibold leading-tight text-ivt-ink">{{ category.name }}</span>
            </Link>
            <Link :href="route('categories.index')" class="pressable flex min-w-0 flex-col items-center gap-2 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-[22px] bg-ivt-paper-3 text-primary">
                    <IconSquaresFour class="h-7 w-7" />
                </span>
                <span class="text-[12px] font-semibold leading-tight text-ivt-ink">Toate</span>
            </Link>
        </nav>

        <!-- Quote request promo -->
        <div v-if="!isProvider" class="mx-auto max-w-3xl px-4 pt-7 sm:px-6">
            <Link :href="quoteHref" class="pressable relative block overflow-hidden rounded-[28px] bg-gradient-to-br from-ivt-accent-bright to-ivt-accent-light p-5 text-ivt-accent-ink shadow-glow-accent">
                <IconMegaphone class="pointer-events-none absolute -bottom-4 -right-3 h-28 w-28 -rotate-12 opacity-15" />
                <p class="font-display text-[22px] font-bold leading-tight">Lasă furnizorii să vină la tine</p>
                <p class="mt-1 max-w-[16rem] text-[13px] font-medium opacity-80">Publici o cerere gratuită și primești oferte.</p>
                <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-ivt-ink px-4 py-2.5 text-[13px] font-bold text-white">
                    Cere oferte <IconArrowRight class="h-4 w-4" />
                </span>
            </Link>
        </div>

        <!-- Featured -->
        <section v-if="listings.length" class="mx-auto max-w-3xl px-4 pt-8 sm:px-6">
            <div class="mb-3 flex items-end justify-between gap-3">
                <h2 class="font-display text-[24px] font-bold tracking-tight text-ivt-ink">Recomandate</h2>
                <Link :href="route('listings.index')" class="flex-none text-[13px] font-bold text-primary">Vezi toate →</Link>
            </div>
            <div class="scroll-row">
                <ListingCard
                    v-for="listing in listings"
                    :key="listing.id"
                    :listing="listing"
                    :favorited="favoriteListingIds.includes(listing.id)"
                    :show-favorite="!!user"
                    class="w-[56%] max-w-[220px] flex-none"
                />
            </div>
        </section>

        <!-- How it works -->
        <section class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
            <h2 class="mb-3 font-display text-[24px] font-bold tracking-tight text-ivt-ink">Simplu, în 3 pași</h2>
            <ol class="space-y-2.5">
                <li v-for="(step, index) in steps" :key="step.title" class="flex items-center gap-4 rounded-3xl bg-ivt-paper-2 p-4">
                    <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-white text-primary shadow-ivt-soft">
                        <component :is="step.icon" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[15px] font-bold text-ivt-ink">{{ step.title }}</p>
                        <p class="text-[13px] text-ivt-ink-soft">{{ step.text }}</p>
                    </div>
                    <span class="text-gradient font-display text-3xl font-bold">{{ index + 1 }}</span>
                </li>
            </ol>

            <Link v-if="!user" href="/register" class="pressable mt-5 block rounded-[28px] bg-gradient-to-br from-ivt-ink-2 to-ivt-ink p-5 text-ivt-on-dark">
                <p class="font-display text-[20px] font-bold">Ești furnizor?</p>
                <p class="mt-1 text-[13px] text-ivt-on-dark-dim">Publică primul anunț și primește cereri de la clienți.</p>
                <span class="mt-3 inline-flex items-center gap-2 text-[13px] font-bold text-ivt-accent-bright">Creează cont <IconArrowRight class="h-4 w-4" /></span>
            </Link>
        </section>
    </div>
</template>
