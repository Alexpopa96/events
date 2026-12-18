<script setup>
import AppSearch from '@/Components/App/AppSearch.vue';
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { IconArrowRight, IconMagnifyingGlass, IconFaceSad, IconX, IconCaretDown, IconArrowsDownUp, IconCheck } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import Modal from '@/Components/Modal.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import Pagination from '@/Components/Pagination.vue';
import ListingCard from '@/Components/Listing/Card.vue';
import CategoryFilterPanel from '@/Components/Categories/CategoryFilterPanel.vue';

const props = defineProps({
    category: { type: Object, required: true },
    stats: { type: Object, required: true },
    listings: { type: Object, required: true },
    recommended: { type: Array, default: () => [] },
    favoriteListingIds: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    facets: { type: Object, default: () => ({ rating: {}, featured: 0, price: { min: null, max: null } }) },
    filters: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    place: { type: Object, default: null },
    eventType: { type: Object, default: null },
    pageUrl: { type: String, required: true },
    heading: { type: String, required: true },
    breadcrumbs: { type: Array, default: () => [] },
    intro: { type: String, default: null },
    places: { type: Array, default: () => [] },
    faq: { type: Array, default: () => [] },
    seo: { type: Object, default: null },
});

const search = ref(props.filters.q);
const selectedCounties = ref(props.filters.county_ids.map(Number));
const priceMin = ref(props.filters.price_min ?? '');
const priceMax = ref(props.filters.price_max ?? '');
const rating = ref(props.filters.rating ?? 0);
const featuredOnly = ref(props.filters.featured);
const sort = ref(props.filters.sort);

const showMobileFilters = ref(false);
const showSort = ref(false);
watch(showMobileFilters, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

const activeFilterCount = computed(() => [
    selectedCounties.value.length > 0,
    Boolean(priceMin.value),
    Boolean(priceMax.value),
    Number(rating.value) > 0,
    Boolean(featuredOnly.value),
].filter(Boolean).length);

const sortOptions = [
    { value: 'recommended', label: 'Recomandate' },
    { value: 'price_asc', label: 'Preț: crescător' },
    { value: 'price_desc', label: 'Preț: descrescător' },
    { value: 'rating', label: 'Rating' },
    { value: 'newest', label: 'Cele mai noi' },
];

const applyFilters = (overrides = {}) => {
    router.get(props.pageUrl, {
        q: search.value || undefined,
        county_ids: selectedCounties.value.length ? selectedCounties.value : undefined,
        price_min: priceMin.value || undefined,
        price_max: priceMax.value || undefined,
        rating: rating.value && Number(rating.value) !== 0 ? rating.value : undefined,
        featured: featuredOnly.value || undefined,
        sort: sort.value !== 'recommended' ? sort.value : undefined,
        ...overrides,
    }, { preserveState: true, preserveScroll: true, replace: true, only: ['listings', 'filters', 'favoriteListingIds', 'stats', 'counties', 'facets'] });
};

watch(search, debounce(() => applyFilters({ q: search.value || undefined }), 350));

const pickSort = (value) => {
    showSort.value = false;
    if (value === sort.value) return;
    sort.value = value;
    applyFilters();
};

const setSort = (event) => {
    sort.value = event.target.value;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    selectedCounties.value = [];
    priceMin.value = '';
    priceMax.value = '';
    rating.value = 0;
    featuredOnly.value = false;
    sort.value = 'recommended';
    applyFilters();
    showMobileFilters.value = false;
};

// What is narrowing the results, so each filter can be taken off on its own.
const chips = computed(() => [
    props.filters.q && { key: 'q', label: `„${props.filters.q}”`, clear: () => { search.value = ''; } },
    ...selectedCounties.value.map((id) => ({
        key: `county-${id}`,
        label: props.counties.find((county) => county.id === id)?.name ?? 'Județ',
        clear: () => { selectedCounties.value = selectedCounties.value.filter((item) => item !== id); },
    })),
    priceMin.value && { key: 'min', label: `de la ${priceMin.value} RON`, clear: () => { priceMin.value = ''; } },
    priceMax.value && { key: 'max', label: `până la ${priceMax.value} RON`, clear: () => { priceMax.value = ''; } },
    Number(rating.value) > 0 && { key: 'rating', label: `★ ${rating.value}+`, clear: () => { rating.value = 0; } },
    featuredOnly.value && { key: 'featured', label: 'Doar Premium', clear: () => { featuredOnly.value = false; } },
].filter(Boolean));

const removeChip = (chip) => {
    chip.clear();
    // The search box applies itself through its watcher.
    if (chip.key !== 'q') applyFilters();
};

const favoritedIds = computed(() => new Set(props.favoriteListingIds));
</script>

<template>
    <Head :title="seo?.full_title ?? category.name" />

    <div class="bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- Phones: title, then search, filters and sort that stay under the app bar while scrolling. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[28px] !font-extrabold leading-[1.08] tracking-tight text-ivt-ink">{{ heading }}</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">{{ [`${stats.listingsCount} furnizori`, stats.avgRating && `★ ${stats.avgRating}`, `${stats.reviewsCount} recenzii`].filter(Boolean).join(' · ') }}</p>
                </div>
            </header>

            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <AppSearch v-model="search" compact bordered placeholder="Nume sau zonă…" filters :filter-count="activeFilterCount" @filters="showMobileFilters = true">
                        <button type="button" class="pressable flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent" aria-label="Sortare" aria-haspopup="dialog" @click="showSort = true">
                            <IconArrowsDownUp class="h-6 w-6" />
                        </button>
                    </AppSearch>
                </div>
            </div>

            <!-- Desktop hero -->
            <section class="relative z-30 hidden pb-5 pt-4 lg:block lg:pb-6">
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
                    <p class="flex flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint">
                        <template v-for="(crumb, index) in breadcrumbs" :key="crumb.url">
                            <span v-if="index > 0" class="opacity-50">/</span>
                            <Link v-if="index < breadcrumbs.length - 1" :href="crumb.url" class="transition-colors hover:text-primary">{{ crumb.name }}</Link>
                            <span v-else class="text-ivt-ink-soft">{{ crumb.name }}</span>
                        </template>
                    </p>

                    <div class="mt-4 grid items-end gap-x-10 gap-y-4 lg:grid-cols-[1fr_auto]">
                        <div class="min-w-0">
                            <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 py-1 pl-1.5 pr-3.5 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                                <span class="rounded-full bg-brand px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wider text-white">{{ stats.listingsCount }}</span>
                                furnizori<template v-if="stats.avgRating"> · ★ {{ stats.avgRating }}</template> · {{ stats.reviewsCount }} recenzii
                            </p>
                            <h1 class="mt-3 max-w-3xl text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">{{ heading }}</h1>
                            <p class="mt-2 max-w-[560px] text-[14.5px] leading-relaxed text-ivt-ink-soft">{{ intro || category.description }}</p>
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
                                        placeholder="nume sau zonă…"
                                        autocomplete="off"
                                        aria-label="Caută după nume sau zonă"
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
                            <a href="#rezultate" class="btn-brand whitespace-nowrap rounded-2xl px-7 py-3.5 text-sm font-bold">
                                {{ search ? `${listings.total} rezultate` : 'Vezi furnizorii' }}
                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <Modal :show="showSort" max-width="sm" @close="showSort = false">
                <div class="p-4">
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

            <section id="rezultate" class="mx-auto max-w-[1600px] scroll-mt-28 px-3 pb-12 pt-4 sm:px-6 lg:scroll-mt-36 lg:px-8 lg:pb-20 lg:pt-2">
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-[272px_1fr] lg:py-2">
                    <!-- FILTERS -->
                    <aside class="hidden self-start rounded-[24px] border border-ivt-line bg-white p-6 shadow-ivt-soft lg:sticky lg:top-[130px] lg:block lg:max-h-[calc(100vh-150px)] lg:overflow-y-auto lg:[scrollbar-width:thin]">
                        <div class="mb-5 flex items-center justify-between">
                            <h2 class="flex items-center gap-2 font-display text-[19px] tracking-tight">
                                Filtre
                                <span v-if="activeFilterCount" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-ivt-ink px-1.5 font-invita text-[11px] font-bold text-ivt-accent-bright">{{ activeFilterCount }}</span>
                            </h2>
                            <button v-if="activeFilterCount" type="button" class="text-[12.5px] font-semibold text-primary hover:underline" @click="resetFilters">Resetează</button>
                        </div>
                        <CategoryFilterPanel
                            v-model:selected-counties="selectedCounties"
                            v-model:price-min="priceMin"
                            v-model:price-max="priceMax"
                            v-model:rating="rating"
                            v-model:featured-only="featuredOnly"
                            :counties="counties"
                            :facets="facets"
                            @apply="applyFilters()"
                        />
                    </aside>

                    <!-- RESULTS -->
                    <div class="min-w-0">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2 lg:gap-4">
                    <p class="text-[13.5px] text-ivt-ink-soft">
                        <span class="font-display text-[18px] tabular-nums text-ivt-ink sm:text-[22px]">{{ listings.total }}</span>
                        {{ listings.total === 1 ? 'rezultat' : 'rezultate' }}
                    </p>
                    <div class="relative max-lg:hidden">
                        <select
                            :value="sort"
                            aria-label="Sortează"
                            class="appearance-none rounded-full border border-ivt-line bg-white bg-none py-2 pl-4 pr-9 text-[13px] font-semibold text-ivt-ink transition-colors hover:border-primary/30 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            @change="setSort"
                        >
                            <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                        <IconCaretDown class="pointer-events-none absolute right-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ivt-ink-faint" stroke-width="2.5" />
                    </div>
                </div>

                <div v-if="chips.length" class="mb-5 flex flex-wrap items-center gap-2">
                    <button
                        v-for="chip in chips"
                        :key="chip.key"
                        type="button"
                        class="group inline-flex max-w-full items-center gap-1.5 rounded-full bg-primary/[0.08] py-1 pl-3 pr-1.5 text-[12.5px] font-semibold text-primary transition-colors hover:bg-primary/[0.14]"
                        :aria-label="`Elimină filtrul ${chip.label}`"
                        @click="removeChip(chip)"
                    >
                        <span class="truncate">{{ chip.label }}</span>
                        <span class="flex h-5 w-5 flex-none items-center justify-center rounded-full bg-white/70 transition-colors group-hover:bg-white"><IconX class="h-3 w-3" stroke-width="2.5" /></span>
                    </button>
                    <button type="button" class="ml-1 text-[12.5px] font-semibold text-ivt-ink-faint underline-offset-4 transition-colors hover:text-ivt-ink hover:underline" @click="resetFilters">Șterge tot</button>
                </div>


                <div v-if="listings.data.length" class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4">
                    <ListingCard
                        v-for="item in listings.data"
                        :key="item.id"
                        :listing="item"
                        :favorited="favoritedIds.has(item.id)"
                    />
                </div>

                <div v-else class="flex flex-col items-center px-5 py-16 text-center">
                    <IconFaceSad class="h-8 w-8 text-ivt-ink-faint" />
                    <p class="mt-3 font-display text-lg text-ivt-ink">Niciun furnizor nu corespunde filtrelor</p>
                    <button type="button" class="mt-4 rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="resetFilters">Resetează filtrele</button>
                </div>

                <Pagination v-if="listings.last_page > 1" class="mt-10" :name="listings" :links="listings.links"
                            @navigate="(url) => router.get(url, {}, { preserveState: true, preserveScroll: true, only: ['listings', 'filters', 'favoriteListingIds'] })" />
                    </div>
                </div>
            </section>

            <!-- Internal links to related pages + FAQ (also read by search engines) -->
            <section v-if="places.length || faq.length" class="mx-auto grid max-w-[1600px] gap-10 px-3 pb-16 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pb-24">
                <div v-if="places.length" class="space-y-7">
                    <nav v-for="group in places" :key="group.title" :aria-label="group.title">
                        <h2 class="font-display text-[17px] font-bold text-ivt-ink">{{ group.title }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            <li v-for="item in group.items" :key="item.url">
                                <Link :href="item.url" class="inline-flex items-center gap-1.5 rounded-full border border-ivt-line bg-white px-3.5 py-1.5 text-[13px] font-semibold text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary">
                                    {{ item.name }}
                                    <span class="text-[11.5px] font-medium text-ivt-ink-faint">{{ item.count }}</span>
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </div>

                <div v-if="faq.length">
                    <h2 class="font-display text-[17px] font-bold text-ivt-ink">Întrebări frecvente</h2>
                    <div class="mt-3 divide-y divide-ivt-line rounded-2xl border border-ivt-line bg-white">
                        <details v-for="item in faq" :key="item.q" class="group px-5 py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-[14.5px] font-semibold text-ivt-ink">
                                {{ item.q }}
                                <IconCaretDown class="h-4 w-4 flex-none text-ivt-ink-faint transition-transform group-open:rotate-180" />
                            </summary>
                            <p class="mt-2 text-[14px] leading-relaxed text-ivt-ink-soft">{{ item.a }}</p>
                        </details>
                    </div>
                </div>
            </section>
        </main>

        <SiteFooter />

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
                            <CategoryFilterPanel
                                v-model:selected-counties="selectedCounties"
                                v-model:price-min="priceMin"
                                v-model:price-max="priceMax"
                                v-model:rating="rating"
                                v-model:featured-only="featuredOnly"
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
                                class="ml-auto flex-1 rounded-full bg-primary px-5 py-3 text-sm font-semibold text-white"
                            >
                                Vezi {{ listings.total }} furnizori
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Teleport>
    </div>
</template>
