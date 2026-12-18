<script setup>
import AppSearch from '@/Components/App/AppSearch.vue';
import PromotedBadge from '@/Components/PromotedBadge.vue';
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import {
    IconArrowRight,
    IconMagnifyingGlass,
    IconMapPin,
    IconFaceSad,
    IconX,
    IconCheck,
    IconCaretDown,
    IconArrowsDownUp,
    IconSealCheck,
    IconStarFilled,
} from '@/icons';
import Modal from '@/Components/Modal.vue';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import Pagination from '@/Components/Pagination.vue';
import ProviderCard from '@/Components/Providers/ProviderCard.vue';
import ProviderFilterPanel from '@/Components/Providers/ProviderFilterPanel.vue';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const props = defineProps({
    stats: { type: Object, required: true },
    providers: { type: Object, required: true },
    recommended: { type: Array, default: () => [] },
    favoriteProviderIds: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    facets: { type: Object, default: () => ({ rating: {}, featured: 0, price: { min: null, max: null } }) },
    filters: { type: Object, required: true },
});

const favoritedProviderIds = computed(() => new Set(props.favoriteProviderIds));

const search = ref(props.filters.q);
const selectedCategories = ref(props.filters.category_ids.map(Number));
const selectedCounties = ref(props.filters.county_ids.map(Number));
const priceMin = ref(props.filters.price_min ?? '');
const priceMax = ref(props.filters.price_max ?? '');
const rating = ref(props.filters.rating ?? 0);
const featuredOnly = ref(props.filters.featured);
const sort = ref(props.filters.sort);

const showMobileFilters = ref(false);
watch(showMobileFilters, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

const activeFilterCount = computed(() => [
    selectedCategories.value.length > 0,
    selectedCounties.value.length > 0,
    Boolean(priceMin.value),
    Boolean(priceMax.value),
    Number(rating.value) > 0,
    Boolean(featuredOnly.value),
].filter(Boolean).length);

const sortOptions = [
    { value: 'recommended', label: 'Recomandate' },
    { value: 'rating', label: 'Cele mai bine cotate' },
    { value: 'price_asc', label: 'Preț crescător' },
    { value: 'price_desc', label: 'Preț descrescător' },
    { value: 'newest', label: 'Cele mai noi' },
];

const applyFilters = (overrides = {}) => {
    router.get(route('providers.index'), {
        q: search.value || undefined,
        category_ids: selectedCategories.value.length ? selectedCategories.value : undefined,
        county_ids: selectedCounties.value.length ? selectedCounties.value : undefined,
        price_min: priceMin.value || undefined,
        price_max: priceMax.value || undefined,
        rating: rating.value && Number(rating.value) !== 0 ? rating.value : undefined,
        featured: featuredOnly.value || undefined,
        sort: sort.value !== 'recommended' ? sort.value : undefined,
        ...overrides,
    }, { preserveState: true, preserveScroll: true, replace: true, only: ['providers', 'filters', 'stats', 'categories', 'counties', 'facets', 'favoriteProviderIds'] });
};

watch(search, debounce(() => applyFilters({ q: search.value || undefined }), 350));

const setSort = (event) => {
    sort.value = event.target.value;
    applyFilters();
};

const showSort = ref(false);
const pickSort = (value) => {
    showSort.value = false;
    if (value === sort.value) return;
    sort.value = value;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    selectedCategories.value = [];
    selectedCounties.value = [];
    priceMin.value = '';
    priceMax.value = '';
    rating.value = 0;
    featuredOnly.value = false;
    sort.value = 'recommended';
    applyFilters();
    showMobileFilters.value = false;
};

const isChipActive = (id) => (id === null ? selectedCategories.value.length === 0 : selectedCategories.value.length === 1 && selectedCategories.value[0] === id);

const selectChip = (id) => {
    selectedCategories.value = id === null ? [] : [id];
    applyFilters();
};

const location = (item) => [item.locality, item.county].filter(Boolean).join(', ');
</script>

<template>
    <Head :title="$page.props.seo?.full_title ?? 'Furnizori — EventsHub'" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- PAGE HERO -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Furnizori verificați</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">{{ stats.providersCount }} furnizori activi în {{ stats.categoriesCount }} categorii</p>
                </div>
            </header>

            <!-- Phones: search, filters and sort stay under the app bar while scrolling. -->
            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <div>
                        <AppSearch v-model="search" compact bordered placeholder="Nume, categorie sau zonă…" filters :filter-count="activeFilterCount" @filters="showMobileFilters = true">
                            <button type="button" class="pressable flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent" aria-label="Sortare" aria-haspopup="dialog" @click="showSort = true">
                                <IconArrowsDownUp class="h-6 w-6" />
                            </button>
                        </AppSearch>
                    </div>
                    <div v-if="categories.length" class="scroll-row mt-3 !gap-2 !pb-1">
                        <button type="button" class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-2 text-[13px] font-semibold transition-colors" :class="isChipActive(null) ? 'bg-ivt-ink text-white' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'" @click="selectChip(null)">Toate</button>
                        <button v-for="cat in categories" :key="cat.id" type="button" class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-2 text-[13px] font-semibold transition-colors" :class="isChipActive(cat.id) ? 'bg-ivt-ink text-white' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'" @click="selectChip(cat.id)">
                            {{ cat.name }}
                        </button>
                    </div>
                </div>
            </div>

            <section class="hidden lg:block relative z-30 pb-5 pt-4 lg:pb-6 lg:pt-4">
                <div class="pointer-events-none absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_bottom,#000_55%,transparent)]">
                    <div class="absolute -left-40 -top-40 h-[520px] w-[520px] rounded-full bg-primary/15 blur-3xl animate-float-slow" />
                    <div class="absolute -right-32 top-10 h-[460px] w-[460px] rounded-full bg-ivt-blue/15 blur-3xl animate-float-slower" />
                    <div class="absolute bottom-0 left-1/3 h-[320px] w-[320px] rounded-full bg-ivt-accent-bright/15 blur-3xl animate-float-slower" />
                    <div
                        class="absolute inset-0 opacity-[0.35]"
                        style="background-image: radial-gradient(rgba(11,16,32,0.12) 1px, transparent 1px); background-size: 22px 22px; mask-image: radial-gradient(ellipse 70% 60% at 30% 30%, #000 30%, transparent 75%);"
                    />
                </div>

                <div class="relative mx-auto max-w-[1600px] px-6 lg:px-8">
                    <nav class="flex items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                        <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="text-ivt-ink-soft">Furnizori</span>
                    </nav>

                    <div class="mt-4 grid items-end gap-x-10 gap-y-4 lg:grid-cols-[1fr_auto]">
                      <div>
                        <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 py-1 pl-1.5 pr-3.5 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                            <span class="rounded-full bg-brand px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wider text-white">{{ stats.providersCount }}</span>
                            furnizori activi, {{ stats.categoriesCount }} categorii de servicii
                        </p>

                        <h1 class="mt-3 text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">
                            Toți furnizorii pentru eveniment,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">la un click distanță.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">
                            De la fotografi și formații, până la florării și locații — răsfoiește toți furnizorii verificați și filtrează după categorie, oraș sau buget.
                        </p>
                      </div>

                        <div class="ring-gradient relative z-20 grid w-[520px] max-w-full gap-1.5 rounded-[22px] border border-ivt-line bg-white p-2 shadow-ivt-soft transition-shadow focus-within:shadow-ivt-deep hover:shadow-ivt-deep sm:grid-cols-[1fr_auto]">
                            <label class="group flex h-full cursor-text items-center gap-3 rounded-2xl px-4 py-2.5 transition-colors hover:bg-ivt-paper-2">
                                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-ivt-blue transition-colors group-focus-within:bg-brand group-focus-within:text-white group-hover:bg-white">
                                    <IconMagnifyingGlass class="h-[18px] w-[18px]" />
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">Furnizor</span>
                                    <input
                                        v-model="search"
                                        type="text"
                                        placeholder="nume, categorie sau zonă…"
                                        autocomplete="off"
                                        class="w-full truncate border-0 bg-transparent p-0 text-[14.5px] font-semibold text-ivt-ink placeholder:font-semibold placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0"
                                    />
                                </span>
                                <button
                                    v-if="search"
                                    type="button"
                                    class="flex h-6 w-6 flex-none items-center justify-center rounded-full text-ivt-ink-faint transition-colors hover:bg-ivt-paper-3 hover:text-ivt-ink"
                                    aria-label="Șterge căutarea"
                                    @click.prevent="search = ''"
                                >
                                    <IconX class="h-3.5 w-3.5" />
                                </button>
                            </label>
                            <a href="#furnizori" class="btn-brand whitespace-nowrap rounded-2xl px-7 py-3.5 text-sm font-bold">
                                {{ search ? `${providers.total} rezultate` : 'Vezi furnizorii' }}
                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </a>
                        </div>

                    </div>
                </div>
            </section>

            <!-- QUICK CATEGORY BAND -->
            <div id="furnizori" v-if="categories.length" class="hidden lg:block relative z-20 scroll-mt-24 lg:scroll-mt-36 bg-ivt-ink py-4">
                <div class="group flex overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_8%,#000_92%,transparent)]">
                    <div class="flex flex-none animate-marquee items-center group-hover:[animation-play-state:paused]">
                        <template v-for="copy in 2" :key="copy">
                            <button
                                type="button"
                                :tabindex="copy === 2 ? -1 : undefined"
                                :aria-hidden="copy === 2 ? 'true' : undefined"
                                @click="selectChip(null)"
                                class="flex items-center gap-2.5 whitespace-nowrap px-6 font-display text-lg font-semibold transition-colors"
                                :class="isChipActive(null) ? 'text-white underline decoration-ivt-accent-light decoration-2 underline-offset-[6px]' : 'text-white/70 hover:text-white'"
                            >
                                Toate categoriile
                                <span class="ml-4 text-white/40 no-underline" aria-hidden="true">✦</span>
                            </button>
                            <button
                                v-for="cat in categories"
                                :key="`${copy}-${cat.id}`"
                                type="button"
                                :tabindex="copy === 2 ? -1 : undefined"
                                :aria-hidden="copy === 2 ? 'true' : undefined"
                                @click="selectChip(cat.id)"
                                class="flex items-center gap-2.5 whitespace-nowrap px-6 font-display text-lg font-semibold transition-colors"
                                :class="isChipActive(cat.id) ? 'text-white underline decoration-ivt-accent-light decoration-2 underline-offset-[6px]' : 'text-white/70 hover:text-white'"
                            >
                                <component :is="categoryIcon(cat.slug)" class="h-5 w-5 text-ivt-accent-light" stroke-width="1.75" />
                                {{ cat.name }}
                                <span class="ml-4 text-white/40" aria-hidden="true">✦</span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- LISTING -->
            <section class="py-5 pb-10 lg:py-9 lg:pb-[110px]">
                <div class="mx-auto grid max-w-[1600px] grid-cols-1 gap-9 px-3 sm:px-6 lg:grid-cols-[272px_1fr] lg:px-8">

                    <!-- FILTERS -->
                    <aside class="hidden flex-col gap-6 self-start rounded-[18px] border border-ivt-line bg-white p-6 lg:sticky lg:top-32 lg:flex">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold">Filtre</h3>
                            <button type="button" @click="resetFilters" class="text-[12.5px] font-semibold text-primary hover:underline">Resetează</button>
                        </div>

                        <ProviderFilterPanel
                            v-model:selected-categories="selectedCategories"
                            v-model:selected-counties="selectedCounties"
                            v-model:price-min="priceMin"
                            v-model:price-max="priceMax"
                            v-model:rating="rating"
                            v-model:featured-only="featuredOnly"
                            :categories="categories"
                            :counties="counties"
                            :facets="facets"
                            @apply="applyFilters()"
                        />

                        <button
                            type="button"
                            @click="applyFilters()"
                            class="mt-1 w-full rounded-full bg-gradient-to-b from-ivt-ink-2 to-ivt-ink px-5 py-3 text-sm font-semibold text-ivt-paper transition-transform duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_rgba(11,16,32,0.4)]"
                        >
                            Aplică filtrele
                        </button>
                    </aside>

                    <!-- RESULTS -->
                    <div>

                        <!-- RECOMMENDED -->
                        <div v-if="recommended.length" class="mb-11">
                            <div class="mb-[18px] flex flex-wrap items-center gap-2.5">
                                <h3 class="font-display text-[18px] font-medium">Recomandate pentru tine</h3>
                                <span class="text-xs text-ivt-ink-faint">cele mai bine cotate de pe platformă</span>
                            </div>
                            <div class="-mx-3 -mb-6 -mt-3 flex snap-x snap-mandatory scroll-px-3 gap-3 overflow-x-auto px-3 pb-6 pt-3 [overscroll-behavior-x:contain] [scrollbar-width:none] sm:m-0 sm:grid sm:grid-cols-3 sm:gap-4 xl:grid-cols-4 sm:overflow-visible sm:p-0 [&::-webkit-scrollbar]:hidden">
                                <Link
                                    v-for="item in recommended"
                                    :key="item.id"
                                    :href="route('providers.show', item.slug)"
                                    class="group relative isolate flex aspect-[3/4] w-[46%] flex-none snap-start flex-col justify-between overflow-hidden rounded-[24px] bg-gradient-to-br from-ivt-ink-2 to-ivt-ink p-3 text-white sm:aspect-[5/4] sm:rounded-[22px] sm:p-3.5 transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_18px_30px_-16px_rgba(11,16,32,0.55)] sm:w-auto"
                                >
                                    <!-- Photo fills the card; a dark fade at the bottom keeps the text readable. -->
                                    <img v-if="item.cover_url || item.logo_url" :src="item.cover_url || item.logo_url" :alt="item.company_name" class="absolute inset-0 -z-20 h-full w-full object-cover transition-transform duration-700 group-hover:scale-110" loading="lazy" />
                                    <component v-else :is="categoryIcon(item.category_slug)" class="absolute -right-6 top-10 -z-20 h-52 w-52 text-white/10 transition-transform duration-700 group-hover:scale-110 group-hover:-rotate-6" stroke-width="1" />
                                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ivt-ink via-ivt-ink/40 to-transparent" />

                                    <div class="flex items-start justify-between gap-2">
                                        <span class="max-w-[60%] truncate rounded-full bg-white/20 px-2.5 py-1 text-[10px] font-bold backdrop-blur-md sm:px-3 sm:py-1.5 sm:text-[11.5px]">{{ item.category }}</span>
                                        <div class="flex flex-col items-end gap-1.5">
                                            <span v-if="item.rating" class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-1 text-[11.5px] font-bold text-ivt-ink sm:px-2.5 sm:py-1.5 sm:text-[12.5px]">
                                                <IconStarFilled class="h-3 w-3 sm:h-3.5 sm:w-3.5 text-ivt-accent-bright" /> {{ item.rating }}
                                            </span>
                                            <PromotedBadge v-if="item.is_promoted" />
                                            <span v-if="item.is_featured" class="rounded-full bg-ivt-accent-bright px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.08em] text-ivt-accent-ink">Premium</span>
                                        </div>
                                    </div>

                                    <div>
                                        <h4 class="flex items-center gap-1.5 font-display text-[16px] !font-extrabold leading-tight !text-white sm:text-[17px]">
                                            <span class="line-clamp-2 min-w-0">{{ item.company_name }}</span>
                                            <IconSealCheck v-if="item.is_verified" class="h-4 w-4 flex-none text-ivt-accent-bright sm:h-[18px] sm:w-[18px]" title="Verificat ANAF" />
                                        </h4>
                                        <p v-if="location(item)" class="mt-0.5 flex items-center gap-1 text-[11.5px] text-white/75 sm:mt-0.5 sm:text-[12.5px]">
                                            <IconMapPin class="h-3.5 w-3.5 flex-none" /> <span class="truncate">{{ location(item) }}</span>
                                        </p>
                                        <div class="mt-2 flex items-center justify-between gap-2 sm:mt-2.5 sm:gap-3">
                                            <span class="truncate rounded-full bg-white/15 px-2.5 py-1.5 text-[11px] font-semibold backdrop-blur-md sm:px-3 sm:py-1.5 sm:text-[12.5px]">{{ formatListingPrice(item) }}</span>
                                            <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-primary shadow-glow-primary transition-transform duration-300 group-hover:translate-x-0.5 sm:h-9 sm:w-9">
                                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                                            </span>
                                        </div>
                                    </div>
                                </Link>
                            </div>
                        </div>

                        <div class="mb-5 flex items-center justify-between gap-4">
                            <p class="text-[13.5px] text-ivt-ink-soft">
                                <span class="font-display text-[18px] tabular-nums text-ivt-ink sm:text-[22px]">{{ providers.total }}</span>
                                {{ providers.total === 1 ? 'rezultat' : 'rezultate' }}
                            </p>
                            <div class="flex items-center gap-2">
                            <Link :href="route('providers.map')" class="pressable inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white px-4 py-2 text-[13px] font-semibold text-ivt-ink transition-colors hover:border-ivt-ink/30">
                                <IconMapPin class="h-4 w-4" /> Vezi pe hartă
                            </Link>
                            <div class="relative max-lg:hidden">
                                <select
                                    :value="sort"
                                    class="appearance-none rounded-full border border-ivt-line bg-white bg-none py-2 pl-4 pr-9 text-[13px] font-semibold text-ivt-ink transition-colors hover:border-primary/30 focus:border-primary focus:ring-2 focus:ring-primary/20"
                                    aria-label="Sortează"
                                    @change="setSort"
                                >
                                    <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                                <IconCaretDown class="pointer-events-none absolute right-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ivt-ink-faint" stroke-width="2.5" />
                            </div>
                            </div>
                        </div>

                        <!-- PROVIDER GRID -->
                        <div v-if="providers.data.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4">
                            <ProviderCard
                                v-for="item in providers.data"
                                :key="item.id"
                                :provider="item"
                                :favorited="favoritedProviderIds.has(item.id)"
                                poster
                            />
                        </div>

                        <div v-else class="flex flex-col items-center justify-center rounded-2xl border border-ivt-line bg-white px-5 py-16 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-ivt-paper-2 text-primary">
                                <IconFaceSad class="h-6 w-6" />
                            </span>
                            <p class="mt-3 font-display text-[20px] text-ivt-ink">Niciun furnizor nu corespunde filtrelor tale</p>
                            <p class="mt-1.5 max-w-sm text-sm text-ivt-ink-soft">Încearcă să lărgești bugetul, să elimini o categorie sau să resetezi filtrele.</p>
                        </div>

                        <!-- PAGINATION -->
                        <Pagination v-if="providers.last_page > 1" class="mt-11" :name="providers" :links="providers.links"
                                    @navigate="(url) => router.get(url, {}, { preserveState: true, preserveScroll: true, only: ['providers', 'filters'] })" />
                    </div>

                </div>
            </section>
        </main>

        <SiteFooter />

        <Modal :show="showSort" max-width="sm" @close="showSort = false">
            <div class="p-4 font-invita">
                <div class="flex items-center justify-between gap-3 px-1">
                    <h3 class="text-base font-semibold text-ivt-ink">Sortare</h3>
                    <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft hover:bg-ivt-paper-2" aria-label="Închide" @click="showSort = false">
                        <IconX class="h-4 w-4" />
                    </button>
                </div>
                <ul class="mt-3 space-y-1">
                    <li v-for="option in sortOptions" :key="option.value">
                        <button
                            type="button"
                            :aria-pressed="sort === option.value"
                            class="flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left text-[15px] font-semibold transition-colors"
                            :class="sort === option.value ? 'bg-primary/10 text-primary' : 'text-ivt-ink hover:bg-ivt-paper-2'"
                            @click="pickSort(option.value)"
                        >
                            {{ option.label }}
                            <IconCheck v-if="sort === option.value" class="h-4 w-4 flex-none" />
                        </button>
                    </li>
                </ul>
            </div>
        </Modal>

        <!-- MOBILE FILTERS BOTTOM SHEET -->
        <Teleport to="body">
            <div v-if="showMobileFilters" class="fixed inset-0 z-50 lg:hidden">
                <Transition
                    enter-active-class="transition-opacity duration-300 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-200 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                    appear
                >
                    <div class="absolute inset-0 bg-ivt-ink/50" @click="showMobileFilters = false" />
                </Transition>

                <Transition
                    enter-active-class="transition-transform duration-300 ease-out"
                    enter-from-class="translate-y-full"
                    enter-to-class="translate-y-0"
                    leave-active-class="transition-transform duration-200 ease-in"
                    leave-from-class="translate-y-0"
                    leave-to-class="translate-y-full"
                    appear
                >
                    <div class="absolute inset-x-0 bottom-0 flex max-h-[85vh] flex-col rounded-t-[22px] bg-white shadow-ivt-deep">
                        <div class="flex items-center justify-between border-b border-ivt-line px-6 py-4">
                            <h3 class="text-base font-semibold text-ivt-ink">Filtre</h3>
                            <button type="button" @click="showMobileFilters = false" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft hover:bg-ivt-paper-2">
                                <IconX class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="overflow-y-auto px-6 py-5">
                            <ProviderFilterPanel
                                v-model:selected-categories="selectedCategories"
                                v-model:selected-counties="selectedCounties"
                                v-model:price-min="priceMin"
                                v-model:price-max="priceMax"
                                v-model:rating="rating"
                                v-model:featured-only="featuredOnly"
                                :categories="categories"
                                :counties="counties"
                                :facets="facets"
                                @apply="applyFilters()"
                            />
                        </div>

                        <div class="flex items-center gap-3 border-t border-ivt-line px-6 py-4">
                            <button type="button" @click="resetFilters" class="text-[13px] font-semibold text-primary hover:underline">Resetează</button>
                            <button
                                type="button"
                                @click="applyFilters(); showMobileFilters = false"
                                class="pressable ml-auto flex-1 rounded-full bg-primary px-5 py-3.5 text-sm font-bold text-white shadow-glow-primary"
                            >
                                Vezi {{ providers.total }} furnizori
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Teleport>
    </div>
</template>
