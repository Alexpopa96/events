<script setup>
import ListingCard from '@/Components/Listing/Card.vue';
import RichContent from '@/Components/RichContent.vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useAppScreen } from '@/Composables/useAppScreen';
import SearchableSelectModal from '@/Components/SearchableSelectModal.vue';
import {
    IconMapPin,
    IconPhone,
    IconEnvelope,
    IconChatText,
    IconShare,
    IconGlobe,
    IconSealCheck,
    IconImage,
    IconEye,
    IconHeart,
    IconCalendarBlank,
    IconCheck,
    IconX,
    IconClock,
    IconCaretLeft,
    IconCaretRight,
    IconPlayCircle,
    IconStorefront,
    IconSquaresFour,
    IconCaretUpDown,
    IconSparkle,
    IconArrowRight,
    IconHeartFilled,
    IconStarFilled,
} from '@/icons';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import DiscountBadge from '@/Components/DiscountBadge.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import RequestForm from '@/Components/Listing/RequestForm.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useProviderFavoriteToggle } from '@/Composables/useProviderFavoriteToggle';


const props = defineProps({
    provider: { type: Object, required: true },
    listings: { type: Array, default: () => [] },
    gallery: { type: Array, default: () => [] },
    reviews: { type: Array, default: () => [] },
    showsAvailability: Boolean,
    serviceCalendars: { type: Array, default: () => [] },
    eventTypes: { type: Array, default: () => [] },
    canContact: Boolean,
    unavailableDates: { type: Array, default: () => [] },
});

/* ---------- availability check ---------- */
const checkDate = ref('');
const serviceStatuses = computed(() => props.serviceCalendars.map((service) => ({
    id: service.id,
    title: service.title,
    free: !service.unavailableDates.includes(checkDate.value),
})));

const { isFavorited, toggle: toggleFavorite } = useProviderFavoriteToggle(
    props.provider.slug,
    props.provider.is_favorited,
    null,
    props.provider.logo_url ?? props.provider.cover_url ?? props.gallery[0]?.url ?? null,
);

const location = computed(() => [props.provider.locality, props.provider.county].filter(Boolean).join(', '));

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

/* ---------- hero title: last word gets the gradient + underline ---------- */
const titleWords = computed(() => props.provider.company_name.trim().split(/\s+/));
const titleLead = computed(() => titleWords.value.slice(0, -1).join(' '));
const titleAccent = computed(() => titleWords.value.at(-1));

/* ---------- share ---------- */
const shareCopied = ref(false);
const shareProvider = async () => {
    const shareData = { title: props.provider.company_name, url: window.location.href };
    if (navigator.share) {
        try { await navigator.share(shareData); } catch { /* cancelled */ }
        return;
    }
    await navigator.clipboard.writeText(window.location.href);
    shareCopied.value = true;
    setTimeout(() => { shareCopied.value = false; }, 2000);
};

/* ---------- photos and headline ---------- */
const mainCategory = computed(() => props.provider.categories[0] ?? null);
const minPrice = computed(() => {
    const prices = props.listings.filter((item) => item.price_type !== 'on_request' && item.price_from).map((item) => Number(item.price_from));
    return prices.length ? Math.min(...prices) : null;
});
const startingPrice = computed(() => (minPrice.value ? formatListingPrice({ price_type: 'starting_from', price_from: minPrice.value, currency: 'RON' }) : 'La cerere'));

const slide = ref(0);
const slider = ref(null);
// Wraps around, so either arrow walks through every photo.
const goToSlide = (index) => {
    const count = props.gallery.length;
    slider.value.scrollTo({ left: ((index + count) % count) * slider.value.clientWidth, behavior: 'smooth' });
};
const onSlide = (event) => {
    slide.value = Math.round(event.target.scrollLeft / event.target.clientWidth);
};

// How many photos the desktop mosaic shows, and in how many columns, so it never has empty cells.
const mosaic = computed(() => {
    const count = props.gallery.length;
    if (count >= 5) return { shown: 5, grid: 'grid-cols-4 grid-rows-2', big: 'col-span-2 row-span-2' };
    if (count >= 2) return { shown: Math.min(count, 3), grid: 'grid-cols-3 grid-rows-2', big: 'col-span-2 row-span-2', stretch: count === 2 };
    return { shown: 1, grid: 'grid-cols-1 grid-rows-1', big: '' };
});

/* ---------- sections ---------- */
const sections = computed(() => [
    { id: 'prezentare', label: 'Prezentare' },
    { id: 'anunturi', label: 'Anunțuri', count: props.listings.length },
    ...(props.gallery.length ? [{ id: 'galerie', label: 'Galerie', count: props.gallery.length }] : []),
    { id: 'recenzii', label: 'Recenzii', count: props.provider.reviews_count },
]);

// The bar marks the section being read: the last one whose top has passed under it.
const sectionBar = ref(null);
const activeSection = ref('prezentare');
const spy = () => {
    const line = (sectionBar.value?.getBoundingClientRect().bottom ?? 0) + 40;
    const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
    const passed = sections.value.filter((section) => {
        const top = document.getElementById(section.id)?.getBoundingClientRect().top;
        return top !== undefined && top <= (atEnd ? window.innerHeight : line);
    });
    activeSection.value = passed.at(-1)?.id ?? sections.value[0]?.id;
};
// Lands the heading just under the stuck bar, however tall the phone's status area is.
const goToSection = (id) => {
    const target = document.getElementById(id);
    if (!target || !sectionBar.value) return;
    const offset = parseFloat(getComputedStyle(sectionBar.value).top) + sectionBar.value.offsetHeight + 8;
    window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
};
// On phones the bar itself may scroll: keep the marked one in view.
watch(activeSection, (id) => {
    const link = sectionBar.value?.querySelector(`[data-section="${id}"]`);
    if (link) link.parentElement.scrollTo({ left: link.offsetLeft - link.parentElement.clientWidth / 2 + link.offsetWidth / 2, behavior: 'smooth' });
});
onMounted(() => { window.addEventListener('scroll', spy, { passive: true }); spy(); });
onUnmounted(() => window.removeEventListener('scroll', spy));

// Phones get flat sections separated by a hairline; the framed card is for desktop.
const card = 'max-lg:border-t max-lg:border-ivt-line max-lg:pt-6 max-lg:first-of-type:border-0 max-lg:first-of-type:pt-0 lg:rounded-3xl lg:bg-white lg:p-7 lg:shadow-[0_10px_32px_-10px_rgba(11,16,32,0.22)] lg:ring-1 lg:ring-primary/10';
const iconButton = 'flex h-10 w-10 items-center justify-center rounded-full bg-white ring-1 ring-ivt-line transition-colors hover:text-primary hover:ring-primary/40';
// On the phone bar once it turns into the app header.
const darkIconButton = 'flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white';

const { goBack } = useAppScreen();
const pastCover = ref(false);
const onScroll = () => { pastCover.value = window.scrollY > 160; };
onMounted(() => { window.addEventListener('scroll', onScroll, { passive: true }); onScroll(); });
onUnmounted(() => window.removeEventListener('scroll', onScroll));

/* ---------- listings filter ---------- */
const activeCategory = ref(null);

const categoryChips = computed(() => props.provider.categories.map((category) => ({
    ...category,
    count: props.listings.filter((item) => item.category_slug === category.slug).length,
})));

// Dropdown options: "all" first, then one entry per category the provider lists in.
const categoryOptions = computed(() => [
    { slug: null, name: 'Toate serviciile', count: props.listings.length },
    ...categoryChips.value,
]);
const categoryModalOpen = ref(false);
const categoryModalOptions = computed(() => categoryOptions.value.map((option) => ({
    id: option.slug ?? 'all',
    name: option.name,
    meta: `${option.count} ${option.count === 1 ? 'anunț' : 'anunțuri'}`,
    icon: option.slug ? categoryIcon(option.slug) : IconSquaresFour,
})));
const pickCategory = (id) => {
    activeCategory.value = id === 'all' ? null : id;
    categoryModalOpen.value = false;
};
const activeChip = computed(() => categoryChips.value.find((category) => category.slug === activeCategory.value) ?? null);

const filteredListings = computed(() => (
    activeCategory.value
        ? props.listings.filter((item) => item.category_slug === activeCategory.value)
        : props.listings
));

/* ---------- gallery / lightbox ---------- */
const lightboxIndex = ref(null);
const activeLightboxMedia = computed(() => (lightboxIndex.value !== null ? props.gallery[lightboxIndex.value] : null));
const openLightbox = (index) => { lightboxIndex.value = index; };
const closeLightbox = () => { lightboxIndex.value = null; };
const nextMedia = () => { lightboxIndex.value = (lightboxIndex.value + 1) % props.gallery.length; };
const prevMedia = () => { lightboxIndex.value = (lightboxIndex.value - 1 + props.gallery.length) % props.gallery.length; };

const onKeydown = (event) => {
    if (lightboxIndex.value === null) return;
    if (event.key === 'Escape') closeLightbox();
    if (event.key === 'ArrowRight') nextMedia();
    if (event.key === 'ArrowLeft') prevMedia();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

/* ---------- reviews ---------- */
const reviewsExpanded = ref(false);
const visibleReviews = computed(() => (reviewsExpanded.value ? props.reviews : props.reviews.slice(0, 3)));

const ratingCounts = computed(() => {
    const counts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
    props.reviews.forEach((review) => { counts[review.rating] = (counts[review.rating] ?? 0) + 1; });
    return counts;
});
const ratingPct = (star) => (props.reviews.length ? Math.round((ratingCounts.value[star] / props.reviews.length) * 100) : 0);

/* ---------- sidebar ---------- */
const socialLabels = { facebook: 'FB', instagram: 'IG', tiktok: 'TT' };
const socialLinks = computed(() => Object.entries(props.provider.social_links ?? {})
    .filter(([, url]) => url)
    .map(([platform, url]) => ({ platform, url, label: socialLabels[platform] ?? platform.slice(0, 2).toUpperCase() })));

const infoRows = computed(() => [
    { label: 'Categorii', value: props.provider.categories.map((category) => category.name).join(', ') },
    { label: 'Locație', value: location.value },
    { label: 'Adresă', value: props.provider.address },
    { label: 'Membru din', value: props.provider.member_since },
    { label: 'Anunțuri active', value: props.provider.listings_count },
].filter((row) => row.value !== null && row.value !== undefined && row.value !== ''));
</script>

<template>
    <ClientLayout :title="$page.props.seo?.full_title ?? `${provider.company_name} — EventsHub`">
        <!-- Phones: swipeable photos with the details on a sheet over them. -->
        <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:hidden">
            <div
                class="fixed inset-x-0 top-0 z-30 flex items-center gap-3 px-4 pb-3 pt-[calc(env(safe-area-inset-top)+0.75rem)] transition-colors duration-200"
                :class="pastCover && 'bg-primary-deep shadow-ivt-soft'"
            >
                <button type="button" class="pressable flex h-10 w-10 flex-none items-center justify-center rounded-full" :class="pastCover ? 'bg-white/10 text-white' : 'bg-white text-ivt-ink shadow-ivt-soft ring-1 ring-ivt-line'" aria-label="Înapoi" @click="goBack">
                    <IconCaretLeft class="h-5 w-5" stroke-width="2.5" />
                </button>
                <p class="min-w-0 flex-1 truncate font-display text-[20px] font-semibold text-white transition-opacity duration-200" :class="!pastCover && 'opacity-0'" aria-hidden="true">{{ provider.company_name }}</p>
                <span v-if="shareCopied" class="flex-none rounded-full bg-ivt-ink px-3 py-1.5 text-xs font-medium text-white" role="status">Link copiat</span>
                <button type="button" aria-label="Distribuie profilul" :class="pastCover ? darkIconButton : [iconButton, 'shadow-ivt-soft']" class="pressable flex-none" @click="shareProvider">
                    <IconShare class="h-[18px] w-[18px]" />
                </button>
                <button
                    type="button"
                    :aria-label="isFavorited ? 'Elimină din favorite' : 'Salvează'"
                    :class="pastCover ? darkIconButton : [iconButton, 'shadow-ivt-soft', isFavorited ? 'text-primary' : 'text-ivt-ink']"
                    class="pressable flex-none"
                    @click="toggleFavorite"
                >
                    <IconHeartFilled v-if="isFavorited" class="h-[18px] w-[18px]" />
                    <IconHeart v-else class="h-[18px] w-[18px]" />
                </button>
            </div>

            <div class="relative">
                <div v-if="gallery.length" ref="slider" class="flex aspect-[16/10] max-h-[40vh] w-full snap-x snap-mandatory overflow-x-auto bg-ivt-paper-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" @scroll.passive="onSlide">
                    <button
                        v-for="(media, index) in gallery"
                        :key="media.id"
                        type="button"
                        class="h-full w-full flex-none snap-center"
                        :aria-label="`Deschide ${media.type === 'video' ? 'videoclipul' : 'fotografia'} ${index + 1}`"
                        @click="openLightbox(index)"
                    >
                        <img v-if="media.type !== 'video'" :src="media.url" :alt="provider.company_name" :loading="index ? 'lazy' : 'eager'" class="h-full w-full object-cover" />
                        <span v-else class="flex h-full w-full items-center justify-center bg-ivt-ink"><IconPlayCircle class="h-14 w-14 text-white/80" /></span>
                    </button>
                </div>
                <div v-else class="flex aspect-[16/10] max-h-[40vh] w-full items-center justify-center bg-brand-soft">
                    <component :is="categoryIcon(mainCategory?.slug)" class="h-16 w-16 text-primary/40" />
                </div>

                <template v-if="gallery.length > 1">
                    <button type="button" class="pressable absolute left-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-ivt-ink/25 text-white/90 backdrop-blur-sm" aria-label="Fotografia anterioară" @click="goToSlide(slide - 1)">
                        <IconCaretLeft class="h-4 w-4" stroke-width="2.5" />
                    </button>
                    <button type="button" class="pressable absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-ivt-ink/25 text-white/90 backdrop-blur-sm" aria-label="Fotografia următoare" @click="goToSlide(slide + 1)">
                        <IconCaretRight class="h-4 w-4" stroke-width="2.5" />
                    </button>
                    <span class="pointer-events-none absolute bottom-10 right-4 rounded-full bg-ivt-ink/70 px-2.5 py-1 text-xs font-semibold tabular-nums text-white">{{ slide + 1 }} / {{ gallery.length }}</span>
                </template>
            </div>

            <div class="relative -mt-7 rounded-t-[32px] bg-white px-5 pt-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span v-if="mainCategory" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1.5 text-xs font-bold text-primary">
                        <component :is="categoryIcon(mainCategory.slug)" class="h-3.5 w-3.5" /> {{ mainCategory.name }}
                    </span>
                    <span v-if="provider.is_featured" class="rounded-full bg-ivt-accent-bright px-3 py-1.5 text-[10.5px] font-bold uppercase tracking-[0.07em] text-ivt-accent-ink">Premium</span>
                    <span v-if="provider.is_verified" class="inline-flex items-center gap-1 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-xs font-semibold text-ivt-ink-soft"><IconSealCheck class="h-3.5 w-3.5 text-ivt-teal" /> Verificat ANAF</span>
                </div>
                <h1 class="mt-3 break-words font-display text-[30px] !font-extrabold leading-[1.1] text-ivt-ink">{{ provider.company_name }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-ivt-ink-soft">
                    <span v-if="location" class="inline-flex items-center gap-1.5"><IconMapPin class="h-4 w-4 text-primary" /> {{ location }}</span>
                    <a v-if="provider.rating" href="#recenzii" class="inline-flex items-center gap-1.5 font-semibold text-ivt-ink" @click.prevent="goToSection('recenzii')">
                        <IconStarFilled class="h-4 w-4 text-ivt-accent-bright" /> {{ provider.rating }}
                        <span class="font-normal text-ivt-ink-soft">· {{ provider.reviews_count }} recenzii</span>
                    </a>
                </div>
                <p class="mt-4 font-display text-[24px] font-bold text-primary">{{ startingPrice }}</p>
            </div>
        </div>

        <!-- Breadcrumb and quick actions -->
        <div class="mb-4 hidden items-center justify-between gap-3 lg:flex">
            <nav class="flex min-w-0 flex-wrap items-center gap-2 text-[13px] text-ivt-ink-soft" aria-label="Breadcrumb">
                <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                <span class="text-ivt-ink-soft/40">/</span>
                <Link :href="route('providers.index')" class="transition-colors hover:text-primary">Furnizori</Link>
                <span class="text-ivt-ink-soft/40">/</span>
                <span class="truncate">{{ provider.company_name }}</span>
            </nav>
            <div class="ml-auto flex flex-none items-center gap-2">
                <span v-if="shareCopied" class="rounded-full bg-ivt-ink px-3 py-1.5 text-xs font-medium text-white" role="status">Link copiat</span>
                <button type="button" aria-label="Distribuie profilul" :class="iconButton" @click="shareProvider">
                    <IconShare class="h-[18px] w-[18px]" />
                </button>
                <button type="button" :aria-label="isFavorited ? 'Elimină din favorite' : 'Salvează'" :class="[iconButton, isFavorited ? 'text-primary' : 'text-ivt-ink']" @click="toggleFavorite">
                    <IconHeartFilled v-if="isFavorited" class="h-[18px] w-[18px]" />
                    <IconHeart v-else class="h-[18px] w-[18px]" />
                </button>
            </div>
        </div>

        <!-- Desktop hero: name and price on top, a photo mosaic under them -->
        <header class="hidden lg:block">
            <div class="flex items-end justify-between gap-8">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span v-for="category in provider.categories" :key="category.id" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-[12px] font-bold text-primary">
                            <component :is="categoryIcon(category.slug)" class="h-3.5 w-3.5" /> {{ category.name }}
                        </span>
                        <span v-if="provider.is_featured" class="rounded-full bg-ivt-ink px-3 py-1 text-[10.5px] font-extrabold uppercase tracking-[0.08em] text-ivt-accent-bright">Premium</span>
                        <span v-if="provider.is_verified" class="inline-flex items-center gap-1 rounded-full bg-ivt-paper-2 px-3 py-1 text-[12px] font-semibold text-ivt-ink-soft" title="CUI confirmat la ANAF">
                            <IconSealCheck class="h-3.5 w-3.5 text-ivt-teal" /> Verificat ANAF
                        </span>
                    </div>
                    <h1 class="mt-3 max-w-3xl break-words font-display text-[36px] !font-extrabold leading-[1.08] tracking-tight text-ivt-ink">{{ provider.company_name }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-[14px] text-ivt-ink-soft">
                        <span v-if="location" class="inline-flex items-center gap-1.5"><IconMapPin class="h-4 w-4 text-ivt-ink-faint" /> {{ location }}</span>
                        <a v-if="provider.rating" href="#recenzii" class="inline-flex items-center gap-1.5 font-semibold text-ivt-ink hover:text-primary" @click.prevent="goToSection('recenzii')">
                            <IconStarFilled class="h-4 w-4 text-ivt-accent-bright" /> {{ provider.rating }}
                            <span class="font-normal text-ivt-ink-soft">· {{ provider.reviews_count }} recenzii</span>
                        </a>
                        <span class="inline-flex items-center gap-1.5"><IconSquaresFour class="h-4 w-4 text-ivt-ink-faint" /> {{ provider.listings_count }} {{ provider.listings_count === 1 ? 'anunț' : 'anunțuri' }}</span>
                    </div>
                </div>

                <div class="flex flex-none items-center gap-4 rounded-[22px] bg-white p-2 pl-5 shadow-ivt-soft ring-1 ring-ivt-line">
                    <div>
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">Prețuri</p>
                        <p class="font-display text-[22px] !font-extrabold leading-tight text-ivt-ink">{{ startingPrice }}</p>
                    </div>
                    <a href="#contact" class="inline-flex items-center gap-2 whitespace-nowrap rounded-2xl bg-primary px-5 py-3.5 text-sm font-bold text-white shadow-glow-primary transition-colors hover:bg-primary-deep">
                        <IconChatText class="h-4 w-4" /> Contactează
                    </a>
                </div>
            </div>

            <!-- Mosaic: one big photo and up to four small ones -->
            <div v-if="gallery.length" class="mt-6 grid gap-2.5 overflow-hidden rounded-[28px]" :class="[mosaic.grid, mosaic.shown === 1 ? 'h-[440px]' : 'h-[420px]']">
                <button
                    v-for="(media, index) in gallery.slice(0, mosaic.shown)"
                    :key="media.id"
                    type="button"
                    class="group relative overflow-hidden bg-ivt-paper-3 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/40"
                    :class="[index === 0 ? mosaic.big : '', index === 1 && mosaic.stretch ? 'row-span-2' : '']"
                    :aria-label="`Deschide ${media.type === 'video' ? 'videoclipul' : 'fotografia'} ${index + 1}`"
                    @click="openLightbox(index)"
                >
                    <img v-if="media.type !== 'video'" :src="media.url" :alt="index === 0 ? provider.company_name : ''" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" :loading="index === 0 ? 'eager' : 'lazy'" />
                    <span v-else class="flex h-full w-full items-center justify-center bg-ivt-ink"><IconPlayCircle class="h-12 w-12 text-white/80" /></span>
                    <span class="pointer-events-none absolute inset-0 bg-ivt-ink/0 transition-colors duration-300 group-hover:bg-ivt-ink/10" />
                    <span v-if="index === mosaic.shown - 1 && gallery.length > 1" class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3.5 py-2 text-[12.5px] font-bold text-ivt-ink shadow-ivt-soft backdrop-blur">
                        <IconImage class="h-4 w-4" /> Vezi toate cele {{ gallery.length }}
                    </span>
                </button>
            </div>
            <div v-else class="mt-6 flex h-[260px] items-center justify-center rounded-[28px] bg-ivt-paper-2">
                <component :is="categoryIcon(mainCategory?.slug)" class="h-16 w-16 text-ivt-ink/15" stroke-width="1.25" />
            </div>
        </header>

        <div class="mt-4 grid grid-cols-1 items-start gap-6 lg:mt-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <!-- Main column -->
            <div class="min-w-0 space-y-6">
                <!-- Sections bar -->
                <nav ref="sectionBar" class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-20 -mx-4 bg-white px-4 py-0 shadow-[0_1px_0_0_rgba(11,16,32,0.08)] sm:-mx-6 sm:px-6 lg:top-[100px] lg:bg-ivt-paper/90 lg:py-2 lg:shadow-none lg:backdrop-blur-xl lg:mx-0 lg:bg-transparent lg:px-0 lg:backdrop-blur-none" aria-label="Secțiuni">
                    <div class="flex gap-1 overflow-x-auto [scrollbar-width:none] lg:gap-1 lg:rounded-full lg:bg-white lg:p-1 lg:shadow-ivt-soft lg:ring-1 lg:ring-ivt-line">
                        <a
                            v-for="section in sections"
                            :key="section.id"
                            :href="`#${section.id}`"
                            :data-section="section.id"
                            class="pressable inline-flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-3.5 text-[14px] font-bold transition-colors duration-150 lg:flex-1 lg:rounded-full lg:border-b-0 lg:px-4 lg:py-2.5 lg:text-[13.5px]"
                            :class="activeSection === section.id ? 'border-primary text-primary lg:bg-primary lg:text-white lg:shadow-glow-primary' : 'border-transparent text-ivt-ink-soft hover:text-primary'"
                            :aria-current="activeSection === section.id ? 'true' : undefined"
                            @click.prevent="goToSection(section.id)"
                        >
                            {{ section.label }}
                            <span v-if="section.count !== undefined" class="rounded-full px-1.5 text-[11px] tabular-nums" :class="activeSection === section.id ? 'bg-primary/10 lg:bg-white/20' : 'bg-ivt-paper-2'">{{ section.count }}</span>
                        </a>
                    </div>
                </nav>

                <!-- Listings -->
                <section id="anunturi" class="scroll-mt-32" :class="card">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display text-xl text-ivt-ink">Serviciile oferite</h2>

                        <div v-if="categoryChips.length > 1" class="w-full sm:w-auto">
                            <button
                                type="button"
                                aria-haspopup="dialog"
                                class="flex w-full items-center gap-3 rounded-2xl bg-white py-2 pl-2 pr-3.5 text-left ring-1 ring-ivt-line transition-all duration-150 hover:ring-primary/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:min-w-[260px]"
                                @click="categoryModalOpen = true"
                            >
                                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <component :is="activeChip ? categoryIcon(activeChip.slug) : IconSquaresFour" class="h-[18px] w-[18px]" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-ink-soft">Serviciu</span>
                                    <span class="block truncate text-sm font-semibold text-ivt-ink">
                                        {{ activeChip?.name ?? 'Toate serviciile' }}
                                        <span class="font-normal text-ivt-ink-soft">· {{ activeChip?.count ?? listings.length }}</span>
                                    </span>
                                </span>
                                <IconCaretUpDown class="h-5 w-5 flex-none text-ivt-ink-soft" />
                            </button>

                            <SearchableSelectModal
                                :show="categoryModalOpen"
                                title="Serviciile oferite"
                                :options="categoryModalOptions"
                                :model-value="activeCategory ?? 'all'"
                                :searchable="false"
                                theme="brand"
                                @select="pickCategory"
                                @close="categoryModalOpen = false"
                            />
                        </div>
                    </div>

                    <div v-if="filteredListings.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                        <ListingCard v-for="item in filteredListings" :key="item.id" :listing="item" :show-favorite="false" />
                    </div>
                    <div v-else class="flex flex-col items-center rounded-3xl border border-dashed border-ivt-line bg-white py-14 text-center">
                        <IconStorefront class="h-8 w-8 text-primary/30" />
                        <p class="mt-3 text-sm font-medium text-ivt-ink-soft">Niciun anunț în această categorie.</p>
                    </div>
                </section>

                <!-- About -->
                <section id="prezentare" class="scroll-mt-32" :class="card">
                    <h2 class="mb-4 font-display text-xl text-ivt-ink">Despre {{ provider.company_name }}</h2>

                    <RichContent v-if="provider.description_html" :html="provider.description_html" class="text-[15px] leading-[1.8] text-ivt-ink-soft" />
                    <p v-else class="text-[15px] leading-[1.8] text-ivt-ink-soft/70">Acest furnizor nu a adăugat încă o descriere.</p>

                    <div class="mt-5 grid grid-cols-3 gap-3">
                        <div class="rounded-2xl bg-ivt-paper-2/60 px-4 py-3.5">
                            <IconStarFilled class="h-5 w-5 text-primary" />
                            <p class="mt-2 font-display text-2xl text-ivt-ink">{{ provider.rating ?? '—' }}</p>
                            <span class="text-xs text-ivt-ink-soft">rating mediu</span>
                        </div>
                        <div class="rounded-2xl bg-ivt-paper-2/60 px-4 py-3.5">
                            <IconChatText class="h-5 w-5 text-primary" />
                            <p class="mt-2 font-display text-2xl text-ivt-ink">{{ provider.reviews_count }}</p>
                            <span class="text-xs text-ivt-ink-soft">recenzii</span>
                        </div>
                        <div class="rounded-2xl bg-ivt-paper-2/60 px-4 py-3.5">
                            <IconSquaresFour class="h-5 w-5 text-primary" />
                            <p class="mt-2 font-display text-2xl text-ivt-ink">{{ provider.listings_count }}</p>
                            <span class="text-xs text-ivt-ink-soft">anunțuri active</span>
                        </div>
                    </div>

                    <div v-if="categoryChips.length" class="mt-5">
                        <h3 class="mb-3 text-sm font-semibold text-ivt-ink">Servicii oferite</h3>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <button
                                v-for="category in categoryChips"
                                :key="category.id"
                                type="button"
                                @click="activeCategory = category.slug; goToSection('anunturi')"
                                class="group flex items-center gap-3 rounded-2xl bg-white p-3.5 text-left ring-1 ring-ivt-line transition-all duration-200 hover:bg-primary/5 hover:ring-primary/30"
                            >
                                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    <component :is="categoryIcon(category.slug)" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-ivt-ink">{{ category.name }}</span>
                                    <span class="block text-xs text-ivt-ink-soft">{{ category.count }} {{ category.count === 1 ? 'anunț' : 'anunțuri' }}</span>
                                </span>
                            </button>
                        </div>
                    </div>
                        <div v-if="infoRows.length" class="mt-5 rounded-2xl bg-ivt-paper-2/60 px-5 py-2">
                            <div
                                v-for="(row, index) in infoRows"
                                :key="row.label"
                                class="flex justify-between gap-4 py-2.5 text-[13.5px]"
                                :class="index < infoRows.length - 1 && 'border-b border-primary/10'"
                            >
                                <span class="flex-none text-ivt-ink-soft">{{ row.label }}</span>
                                <span class="text-right font-semibold text-ivt-ink">{{ row.value }}</span>
                            </div>
                        </div>
                </section>

                <!-- Gallery -->
                <section v-if="gallery.length" id="galerie" class="scroll-mt-32" :class="card">
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="font-display text-xl text-ivt-ink">Galerie</h2>
                        <span v-if="gallery.length" class="text-[13px] text-ivt-ink-soft">{{ gallery.length }} fotografii</span>
                    </div>

                    <p v-if="!gallery.length" class="rounded-3xl border border-dashed border-ivt-line bg-white py-12 text-center text-sm text-ivt-ink-soft">
                        Nicio fotografie încă
                    </p>

                    <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <button
                            v-for="(media, index) in gallery"
                            :key="media.id"
                            type="button"
                            @click="openLightbox(index)"
                            class="group relative aspect-square overflow-hidden rounded-2xl bg-primary/5"
                        >
                            <img
                                v-if="media.type !== 'video'"
                                :src="media.url"
                                :alt="media.listing_title ?? provider.company_name"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center bg-ivt-ink">
                                <IconPlayCircle class="h-9 w-9 text-white/80" />
                            </div>
                            <span
                                v-if="media.listing_title"
                                class="absolute inset-x-2.5 bottom-2.5 truncate rounded-full bg-ivt-ink/70 px-2.5 py-1 text-[11px] font-semibold text-white opacity-0 backdrop-blur transition-opacity duration-200 group-hover:opacity-100"
                            >{{ media.listing_title }}</span>
                        </button>
                    </div>
                </section>

                <!-- Reviews -->
                <section id="recenzii" class="scroll-mt-32" :class="card">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-2">
                        <h2 class="font-display text-xl text-ivt-ink">Recenzii</h2>
                        <span v-if="reviews.length" class="text-[13px] text-ivt-ink-soft">din toate anunțurile furnizorului</span>
                    </div>

                    <div v-if="!reviews.length" class="flex flex-col items-center justify-center px-5 py-10 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <IconStarFilled class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-medium text-ivt-ink">Nicio recenzie încă</p>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Acest furnizor nu a primit încă recenzii.</p>
                    </div>

                    <template v-else>
                        <div class="mb-6 flex flex-wrap items-center gap-9 border-b border-ivt-line pb-7">
                            <div class="text-center">
                                <p class="font-display text-5xl text-ivt-ink">{{ provider.rating }}</p>
                                <div class="mt-1 flex justify-center gap-0.5">
                                    <IconStarFilled v-for="n in 5" :key="n" class="h-4 w-4" :class="n <= Math.round(provider.rating ?? 0) ? 'text-primary' : 'text-primary/20'" />
                                </div>
                                <p class="mt-1.5 text-xs text-ivt-ink-soft">din {{ provider.reviews_count }} recenzii</p>
                            </div>
                            <div class="min-w-[220px] flex-1 space-y-2">
                                <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-2.5 text-xs text-ivt-ink-soft">
                                    <span class="w-6">{{ star }}★</span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-primary/10">
                                        <span class="block h-full rounded-full bg-primary" :style="{ width: ratingPct(star) + '%' }" />
                                    </span>
                                    <span class="w-8 text-right">{{ ratingPct(star) }}%</span>
                                </div>
                            </div>
                        </div>

                        <ul class="divide-y divide-ivt-line">
                            <li v-for="review in visibleReviews" :key="review.id" class="py-5 first:pt-0 last:pb-0">
                                <div class="mb-2 flex items-center gap-3">
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary-bright text-xs font-semibold text-white">
                                        {{ initials(review.author) }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ivt-ink">{{ review.author }}</p>
                                        <p class="truncate text-xs text-ivt-ink-soft">
                                            {{ review.created_at }}<template v-if="review.listing_title"> · {{ review.listing_title }}</template>
                                        </p>
                                    </div>
                                    <span class="flex flex-none items-center gap-1 rounded-full bg-primary/5 px-2.5 py-1 text-xs font-semibold text-ivt-ink">
                                        <IconStarFilled class="h-3.5 w-3.5 text-primary" /> {{ review.rating }}
                                    </span>
                                </div>
                                <p v-if="review.comment" class="text-sm leading-relaxed text-ivt-ink-soft">{{ review.comment }}</p>
                                <div v-if="review.provider_reply" class="mt-3 rounded-2xl bg-primary/5 p-4">
                                    <p class="text-xs font-semibold text-ivt-ink">
                                        Răspuns de la {{ provider.company_name }}
                                        <span class="font-normal text-ivt-ink-soft">· {{ review.provider_replied_at }}</span>
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ivt-ink-soft">{{ review.provider_reply }}</p>
                                </div>
                            </li>
                        </ul>

                        <button
                            v-if="reviews.length > 3"
                            type="button"
                            @click="reviewsExpanded = !reviewsExpanded"
                            class="mt-4 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-ivt-ink ring-1 ring-ivt-line transition-colors duration-150 hover:text-primary hover:ring-primary/40"
                        >
                            {{ reviewsExpanded ? 'Arată mai puține' : `Vezi toate cele ${reviews.length} recenzii` }}
                        </button>
                    </template>
                </section>
            </div>

            <!-- Sidebar -->
            <aside class="lg:sticky lg:top-32 lg:self-start">
                <div class="space-y-3.5">
                    <div id="contact" class="scroll-mt-32 overflow-hidden bg-white ring-1 ring-primary/15 max-lg:-mx-4 max-lg:rounded-none max-lg:ring-0 sm:max-lg:-mx-6 lg:rounded-3xl">
                        <!-- Header -->
                        <div class="relative overflow-hidden bg-gradient-to-br from-primary/[0.09] via-primary/[0.04] to-transparent p-5 pb-4">
                            <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full border-[16px] border-primary/[0.07]" />
                            <div class="relative flex items-center gap-3.5">
                                <span class="flex h-14 w-14 flex-none items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-primary to-primary-bright text-base font-bold text-white shadow-glow-primary ring-4 ring-white">
                                    <img v-if="provider.logo_url" :src="provider.logo_url" class="h-full w-full object-cover" alt="" />
                                    <template v-else>{{ initials(provider.company_name) }}</template>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10.5px] font-bold uppercase tracking-[0.12em] text-primary">Contactează furnizorul</p>
                                    <h3 class="truncate font-display text-[19px] font-bold leading-tight text-ivt-ink">{{ provider.company_name }}</h3>
                                </div>
                            </div>
                            <div v-if="provider.is_verified || provider.response_time_label" class="relative mt-3.5 flex flex-wrap gap-2">
                                <span v-if="provider.is_verified" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[12px] font-semibold text-primary shadow-sm ring-1 ring-primary/10" title="CUI confirmat la ANAF">
                                    <IconSealCheck class="h-4 w-4" /> Verificat ANAF
                                </span>
                                <span v-if="provider.response_time_label" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[12px] font-semibold text-success-700 shadow-sm ring-1 ring-success-200">
                                    <IconClock class="h-4 w-4" /> {{ provider.response_time_label }}
                                </span>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="space-y-4 px-5 pb-5 pt-1">
                            <RequestForm
                                v-if="canContact"
                                :listings="listings"
                                :provider-name="provider.company_name"
                                :event-types="eventTypes"
                                :unavailable-dates="unavailableDates"
                                button-class="btn-brand h-12 w-full text-[15px] shadow-glow-primary"
                            />

                            <template v-if="provider.phone || provider.whatsapp || provider.email">
                                <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-ivt-ink-faint">
                                    <span class="h-px flex-1 bg-ivt-line" /> sau direct <span class="h-px flex-1 bg-ivt-line" />
                                </div>

                                <div class="space-y-2">
                                    <a
                                        v-if="provider.phone"
                                        :href="`tel:${provider.phone}`"
                                        class="group flex items-center gap-3 rounded-2xl bg-ivt-paper-2/70 p-2.5 pr-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:bg-primary/[0.07] hover:shadow-md"
                                    >
                                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-brand text-white shadow-md shadow-primary/25"><IconPhone class="h-5 w-5" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[11px] font-semibold uppercase tracking-[0.08em] text-ivt-ink-soft">Telefon</span>
                                            <span class="block truncate text-[15px] font-bold text-ivt-ink">{{ provider.phone }}</span>
                                        </span>
                                        <IconCaretRight class="h-4 w-4 flex-none text-ivt-ink-soft/50 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-primary" />
                                    </a>
                                    <a
                                        v-if="provider.whatsapp"
                                        :href="`https://wa.me/${provider.whatsapp.replace(/[^0-9]/g, '')}`"
                                        target="_blank"
                                        rel="noopener"
                                        class="group flex items-center gap-3 rounded-2xl bg-ivt-paper-2/70 p-2.5 pr-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:bg-success-50 hover:shadow-md"
                                    >
                                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-success-600 text-white shadow-md shadow-success-600/25"><IconChatText class="h-5 w-5" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[11px] font-semibold uppercase tracking-[0.08em] text-ivt-ink-soft">WhatsApp</span>
                                            <span class="block truncate text-[15px] font-bold text-ivt-ink">Scrie un mesaj</span>
                                        </span>
                                        <IconCaretRight class="h-4 w-4 flex-none text-ivt-ink-soft/50 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-success-700" />
                                    </a>
                                    <a
                                        v-if="provider.email"
                                        :href="`mailto:${provider.email}`"
                                        class="group flex items-center gap-3 rounded-2xl bg-ivt-paper-2/70 p-2.5 pr-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:bg-primary/[0.07] hover:shadow-md"
                                    >
                                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-white text-primary shadow-sm ring-1 ring-primary/15"><IconEnvelope class="h-5 w-5" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[11px] font-semibold uppercase tracking-[0.08em] text-ivt-ink-soft">Email</span>
                                            <span class="block truncate text-[14px] font-bold text-ivt-ink">{{ provider.email }}</span>
                                        </span>
                                        <IconCaretRight class="h-4 w-4 flex-none text-ivt-ink-soft/50 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-primary" />
                                    </a>
                                </div>
                            </template>

                            <div v-if="socialLinks.length || provider.website" class="flex flex-wrap items-center justify-center gap-2 pt-1">
                                <a
                                    v-for="social in socialLinks"
                                    :key="social.platform"
                                    :href="social.url"
                                    target="_blank"
                                    rel="noopener"
                                    :aria-label="social.platform"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-ivt-paper-2/70 text-[11px] font-bold text-ivt-ink-soft transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand hover:text-white"
                                >
                                    {{ social.label }}
                                </a>
                                <a
                                    v-if="provider.website"
                                    :href="provider.website"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Website"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-ivt-paper-2/70 text-ivt-ink-soft transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand hover:text-white"
                                >
                                    <IconGlobe class="h-4 w-4" />
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Availability check -->
                    <div v-if="showsAvailability" class="max-lg:border-t max-lg:border-ivt-line max-lg:pt-6 lg:rounded-3xl lg:bg-white lg:p-5 lg:shadow-[0_10px_32px_-10px_rgba(11,16,32,0.22)] lg:ring-1 lg:ring-primary/10">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-ivt-ink"><IconCalendarBlank class="h-4 w-4 text-primary" /> Verifică disponibilitatea</p>
                        <div class="mt-3">
                            <DatePickerModal
                                v-model="checkDate"
                                title="Verifică disponibilitatea"
                                placeholder="Alege data evenimentului"
                                :min-date="new Date()"
                                :busy-dates="unavailableDates"
                                button-class="rounded-2xl bg-primary/5 px-4 py-3.5 text-[14.5px] font-medium text-ivt-ink ring-1 ring-primary/10 transition-all duration-150 hover:bg-primary/10 hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/40"
                            />
                        </div>
                        <ul v-if="checkDate" class="mt-3 space-y-1.5">
                            <li
                                v-for="service in serviceStatuses"
                                :key="service.id"
                                class="flex items-start gap-2 rounded-xl px-3 py-2.5 text-[13.5px] font-medium"
                                :class="service.free ? 'bg-success-50 text-success-700' : 'bg-danger-50 text-danger-700'"
                            >
                                <IconCheck v-if="service.free" class="mt-0.5 h-4 w-4 flex-none" />
                                <IconX v-else class="mt-0.5 h-4 w-4 flex-none" />
                                <span class="min-w-0 flex-1 break-words">{{ service.title }}</span>
                                <span class="flex-none">{{ service.free ? 'Disponibil' : 'Ocupat' }}</span>
                            </li>
                        </ul>
                    </div>

                </div>
            </aside>
        </div>

        <!-- Mobile contact bar -->
        <div class="fixed inset-x-3 bottom-[calc(var(--tabbar-h)+0.25rem)] z-30 mx-auto max-w-md rounded-[22px] bg-white/90 p-2 shadow-ivt-deep ring-1 ring-ivt-ink/[0.06] backdrop-blur-xl lg:hidden">
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="toggleFavorite"
                    :aria-label="isFavorited ? 'Elimină din favorite' : 'Salvează'"
                    class="flex h-12 w-12 flex-none items-center justify-center rounded-full ring-1 ring-ivt-line"
                    :class="isFavorited ? 'text-primary' : 'text-ivt-ink'"
                >
                    <IconHeartFilled v-if="isFavorited" class="h-5 w-5" />
                    <IconHeart v-else class="h-5 w-5" />
                </button>
                <a
                    v-if="provider.phone"
                    :href="`tel:${provider.phone}`"
                    class="flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-ivt-ink text-sm font-semibold text-white"
                >
                    <IconPhone class="h-4 w-4" /> Sună
                </a>
                <a href="#contact" class="btn-brand h-12 flex-1 text-sm">
                    Contactează
                </a>
            </div>
        </div>
        <div class="h-20 lg:hidden" aria-hidden="true" />

        <!-- Lightbox -->
        <Teleport to="body">
            <div
                v-if="lightboxIndex !== null"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-ivt-ink/90 p-4 backdrop-blur-sm"
                @click.self="closeLightbox"
            >
                <button type="button" @click="closeLightbox" aria-label="Închide" class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white transition-colors duration-150 hover:bg-white/20">
                    <IconX class="h-6 w-6" />
                </button>
                <button
                    v-if="gallery.length > 1"
                    type="button"
                    @click="prevMedia"
                    aria-label="Fotografia anterioară"
                    class="absolute left-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors duration-150 hover:bg-white/20 sm:left-8"
                >
                    <IconCaretLeft class="h-6 w-6" />
                </button>
                <button
                    v-if="gallery.length > 1"
                    type="button"
                    @click="nextMedia"
                    aria-label="Fotografia următoare"
                    class="absolute right-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors duration-150 hover:bg-white/20 sm:right-8"
                >
                    <IconCaretRight class="h-6 w-6" />
                </button>
                <video v-if="activeLightboxMedia?.type === 'video'" :src="activeLightboxMedia.url" controls autoplay class="max-h-[85vh] max-w-full rounded-2xl" />
                <img v-else :src="activeLightboxMedia?.url" :alt="activeLightboxMedia?.listing_title ?? provider.company_name" class="max-h-[85vh] max-w-full rounded-2xl object-contain" />
                <div class="absolute bottom-5 left-1/2 flex -translate-x-1/2 items-center gap-2">
                    <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white">{{ lightboxIndex + 1 }} / {{ gallery.length }}</span>
                    <Link
                        v-if="activeLightboxMedia?.listing_slug"
                        :href="route('listings.show', activeLightboxMedia.listing_slug)"
                        class="max-w-[60vw] truncate rounded-full bg-white px-3 py-1 text-xs font-semibold text-ivt-ink transition-colors hover:text-primary"
                    >
                        {{ activeLightboxMedia.listing_title }} →
                    </Link>
                </div>
            </div>
        </Teleport>
    </ClientLayout>
</template>
