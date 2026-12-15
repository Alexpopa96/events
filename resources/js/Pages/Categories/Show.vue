<script setup>
import AppHero from '@/Components/App/AppHero.vue';
import AppSearch from '@/Components/App/AppSearch.vue';
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { IconMagnifyingGlass, IconFaceSad, IconX, IconCaretDown, IconArrowsDownUp, IconCheck } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import Modal from '@/Components/Modal.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import Pagination from '@/Components/Pagination.vue';
import VendorCard from '@/Components/Listing/VendorCard.vue';
import CategoryFilterPanel from '@/Components/Categories/CategoryFilterPanel.vue';
import { groupCategories } from '@/Composables/useCategoryGroups';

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

// Desktop filter bar: one dropdown open at a time.
const openMenu = ref(null);
const toggleMenu = (key) => { openMenu.value = openMenu.value === key ? null : key; };
const availableCounties = computed(() => props.counties.filter((county) => county.count > 0 || selectedCounties.value.includes(county.id)));
const toggleCounty = (id) => {
    selectedCounties.value = selectedCounties.value.includes(id)
        ? selectedCounties.value.filter((item) => item !== id)
        : [...selectedCounties.value, id];
    applyFilters();
};
const applyPrice = () => {
    openMenu.value = null;
    applyFilters();
};
const ratingOptions = [{ value: 0, label: 'Orice rating' }, { value: 4, label: '★ 4.0+' }, { value: 4.5, label: '★ 4.5+' }];
const setRating = (value) => {
    rating.value = value;
    openMenu.value = null;
    applyFilters();
};
const toggleFeatured = () => {
    featuredOnly.value = !featuredOnly.value;
    applyFilters();
};

const pill = (active) => [
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-4 py-2 text-[13px] font-semibold transition-colors',
    active ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line bg-white text-ivt-ink hover:border-ivt-ink',
];
const dropdown = 'absolute left-0 top-full z-30 mt-2 w-64 rounded-2xl border border-ivt-line bg-white p-3 shadow-ivt-deep';

const favoritedIds = computed(() => new Set(props.favoriteListingIds));

const similarCategories = computed(() => {
    const groups = groupCategories(props.categories);
    const group = groups.find((g) => g.categories.some((c) => c.slug === props.category.slug));
    const pool = group ? group.categories : props.categories;
    return pool.filter((c) => c.slug !== props.category.slug).slice(0, 6);
});
</script>

<template>
    <Head :title="seo?.full_title ?? category.name" />

    <div class="bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- CATEGORY HERO -->
            <AppHero
                compact
                :title="heading"
                :subtitle="[`${stats.listingsCount} furnizori`, stats.avgRating && `★ ${stats.avgRating}`, `${stats.reviewsCount} recenzii`].filter(Boolean).join(' · ')"
            >
                <template #top>
                    <div class="h-3" />
                </template>
                <AppSearch compact v-model="search" placeholder="Nume sau zonă…" filters :filter-count="activeFilterCount" @filters="showMobileFilters = true">
                    <!-- Same look as the filter button. -->
                    <button type="button" class="pressable flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent" aria-label="Sortare" aria-haspopup="dialog" @click="showSort = true">
                        <IconArrowsDownUp class="h-6 w-6" />
                    </button>
                </AppSearch>
            </AppHero>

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

            <section class="mx-auto max-w-[1280px] px-4 pb-12 pt-4 sm:px-6 lg:px-8 lg:pb-20 lg:pt-8">
                <!-- Heading (phones get it from the app header) -->
                <div class="hidden lg:block">
                    <p class="flex flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint">
                        <template v-for="(crumb, index) in breadcrumbs" :key="crumb.url">
                            <span v-if="index > 0">›</span>
                            <Link v-if="index < breadcrumbs.length - 1" :href="crumb.url" class="hover:text-primary">{{ crumb.name }}</Link>
                            <span v-else>{{ crumb.name }}</span>
                        </template>
                    </p>
                    <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-ivt-ink">{{ heading }}</h1>
                    <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ivt-ink-soft">{{ intro || category.description }}</p>
                </div>

                <!-- Filter bar -->
                <div class="hidden items-center justify-between gap-3 lg:mt-6 lg:flex lg:border-y lg:border-ivt-line lg:py-3">
                    <div class="hidden min-w-0 flex-wrap items-center gap-2 lg:flex" @keydown.esc="openMenu = null">
                        <label class="flex w-56 items-center gap-2 rounded-full border border-ivt-line bg-white pl-3.5 pr-2 focus-within:border-primary">
                            <IconMagnifyingGlass class="h-4 w-4 flex-none text-ivt-ink-faint" />
                            <input v-model="search" type="text" placeholder="Caută…" aria-label="Caută după nume sau zonă" class="w-full border-0 bg-transparent px-0 py-2 text-[13px] text-ivt-ink placeholder:text-ivt-ink-faint focus:ring-0" />
                        </label>

                        <div v-if="availableCounties.length" class="relative">
                            <button type="button" :aria-expanded="openMenu === 'county'" :class="pill(selectedCounties.length)" @click="toggleMenu('county')">
                                Județ<template v-if="selectedCounties.length"> ({{ selectedCounties.length }})</template>
                                <IconCaretDown class="h-3.5 w-3.5" />
                            </button>
                            <div v-if="openMenu === 'county'" :class="dropdown">
                                <div class="max-h-64 overflow-y-auto">
                                    <label v-for="county in availableCounties" :key="county.id" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-ivt-ink hover:bg-ivt-paper-2">
                                        <input type="checkbox" :checked="selectedCounties.includes(county.id)" class="rounded border-ivt-line text-primary focus:ring-primary/40" @change="toggleCounty(county.id)" />
                                        {{ county.name }}
                                        <span class="ml-auto text-xs text-ivt-ink-faint">{{ county.count }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="relative">
                            <button type="button" :aria-expanded="openMenu === 'price'" :class="pill(priceMin || priceMax)" @click="toggleMenu('price')">
                                Preț <IconCaretDown class="h-3.5 w-3.5" />
                            </button>
                            <form v-if="openMenu === 'price'" :class="dropdown" @submit.prevent="applyPrice">
                                <div class="flex items-center gap-2">
                                    <input v-model="priceMin" type="number" min="0" placeholder="Min" aria-label="Preț minim" class="w-full rounded-lg border-ivt-line px-2.5 py-2 text-sm focus:border-primary focus:ring-primary/20" />
                                    <span class="text-ivt-ink-faint">–</span>
                                    <input v-model="priceMax" type="number" min="0" placeholder="Max" aria-label="Preț maxim" class="w-full rounded-lg border-ivt-line px-2.5 py-2 text-sm focus:border-primary focus:ring-primary/20" />
                                </div>
                                <button type="submit" class="mt-3 w-full rounded-full bg-primary py-2 text-[13px] font-semibold text-white hover:bg-primary-bright">Aplică</button>
                            </form>
                        </div>

                        <div class="relative">
                            <button type="button" :aria-expanded="openMenu === 'rating'" :class="pill(Number(rating) > 0)" @click="toggleMenu('rating')">
                                {{ Number(rating) > 0 ? `★ ${rating}+` : 'Rating' }} <IconCaretDown class="h-3.5 w-3.5" />
                            </button>
                            <div v-if="openMenu === 'rating'" :class="dropdown">
                                <button
                                    v-for="option in ratingOptions"
                                    :key="option.value"
                                    type="button"
                                    class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-ivt-paper-2"
                                    :class="Number(rating) === option.value ? 'font-semibold text-primary' : 'text-ivt-ink'"
                                    @click="setRating(option.value)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </div>

                        <button v-if="facets.featured || featuredOnly" type="button" :aria-pressed="!!featuredOnly" :class="pill(featuredOnly)" @click="toggleFeatured">Premium</button>
                        <button v-if="activeFilterCount || search" type="button" class="px-2 text-[13px] font-semibold text-ivt-ink-soft underline hover:text-primary" @click="resetFilters">Șterge filtrele</button>

                        <div v-if="openMenu" class="fixed inset-0 z-20" @click="openMenu = null"></div>
                    </div>

                    <select
                        :value="sort"
                        aria-label="Sortare"
                        class="min-w-0 flex-none rounded-full border-ivt-line bg-white py-2 pl-4 pr-9 text-[13px] font-semibold text-ivt-ink focus:border-primary focus:ring-primary/30"
                        @change="setSort"
                    >
                        <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </div>

                <p class="text-sm text-ivt-ink-soft lg:mt-4"><b class="tabular-nums text-ivt-ink">{{ listings.total }}</b> {{ listings.total === 1 ? 'furnizor' : 'furnizori' }}</p>

                <div v-if="chips.length" class="mt-3 flex flex-wrap items-center gap-2 lg:hidden">
                    <button
                        v-for="chip in chips"
                        :key="chip.key"
                        type="button"
                        class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-primary/10 py-1.5 pl-3 pr-2 text-xs font-semibold text-primary"
                        :aria-label="`Elimină filtrul ${chip.label}`"
                        @click="removeChip(chip)"
                    >
                        <span class="truncate">{{ chip.label }}</span> <IconX class="h-3.5 w-3.5 flex-none" />
                    </button>
                </div>

                <div v-if="listings.data.length" class="mt-4 grid grid-cols-2 gap-x-3 gap-y-6 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-5 lg:gap-y-8">
                    <VendorCard
                        v-for="item in listings.data"
                        :key="item.id"
                        :listing="item"
                        :favorited="favoritedIds.has(item.id)"
                        :category-slug="category.slug"
                    />
                </div>

                <div v-else class="flex flex-col items-center px-5 py-16 text-center">
                    <IconFaceSad class="h-8 w-8 text-ivt-ink-faint" />
                    <p class="mt-3 font-display text-lg text-ivt-ink">Niciun furnizor nu corespunde filtrelor</p>
                    <button type="button" class="mt-4 rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="resetFilters">Resetează filtrele</button>
                </div>

                <Pagination v-if="listings.last_page > 1" class="mt-10" :name="listings" :links="listings.links"
                            @navigate="(url) => router.get(url, {}, { preserveState: true, preserveScroll: true, only: ['listings', 'filters', 'favoriteListingIds'] })" />
            </section>

            <!-- Internal links: category × place pages, then other categories -->
            <section v-if="places.length || similarCategories.length" class="border-t border-ivt-line">
                <div class="mx-auto flex max-w-[1280px] flex-col gap-6 px-4 py-10 sm:px-6 lg:px-8">
                    <nav v-for="group in places" :key="group.title" :aria-label="group.title">
                        <h3 class="text-sm font-semibold text-ivt-ink">{{ group.title }}</h3>
                        <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-1">
                            <li v-for="item in group.items" :key="item.url">
                                <Link :href="item.url" class="inline-block py-1 text-sm text-ivt-ink-soft hover:text-primary">
                                    {{ item.name }} <span class="text-xs text-ivt-ink-faint">{{ item.count }}</span>
                                </Link>
                            </li>
                        </ul>
                    </nav>
                    <nav v-if="similarCategories.length" aria-label="Alte categorii">
                        <h3 class="text-sm font-semibold text-ivt-ink">Alte categorii</h3>
                        <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-1">
                            <li v-for="cat in similarCategories" :key="cat.id">
                                <Link :href="route('categories.show', cat.slug)" class="inline-block py-1 text-sm text-ivt-ink-soft hover:text-primary">{{ cat.name }}</Link>
                            </li>
                        </ul>
                    </nav>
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
