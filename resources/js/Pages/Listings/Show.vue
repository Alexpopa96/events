<script setup>
import RichContent from '@/Components/RichContent.vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    IconMapPin,
    IconPhone,
    IconEnvelope,
    IconEye,
    IconChatText,
    IconShare,
    IconPlayCircle,
    IconX,
    IconCaretLeft,
    IconCaretRight,
    IconGlobe,
    IconCheck,
    IconImage,
    IconSealCheck,
    IconHeart,
    IconCalendarBlank,
    IconClock,
    IconHeartFilled,
    IconStarFilled,
} from '@/icons';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import { useAppScreen } from '@/Composables/useAppScreen';
import ListingCard from '@/Components/Listing/Card.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import RequestForm from '@/Components/Listing/RequestForm.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useFavoriteToggle } from '@/Composables/useFavoriteToggle';

const props = defineProps({
    listing: Object,
    related: Array,
    eventTypes: { type: Array, default: () => [] },
    canMessage: { type: Boolean, default: true },
    reviewState: { type: Object, default: () => ({ can_review: false, my_review: null }) },
    unavailableDates: { type: Array, default: () => [] },
    isFavorited: Boolean,
});

/* ---------- availability check ---------- */
const checkDate = ref('');
const dateIsAvailable = computed(() => !props.unavailableDates.includes(checkDate.value));

const page = usePage();
const { goBack } = useAppScreen();
const can = () => page.props.auth.can;
const isGuest = () => !page.props.auth.user;

const listingCoverUrl = (props.listing.media.find((m) => m.is_cover) ?? props.listing.media[0])?.url ?? null;
const { isFavorited, toggle: toggleFavorite } = useFavoriteToggle(props.listing.slug, props.isFavorited, null, listingCoverUrl);

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const trackClick = (type) => {
    axios.post(route('listings.event', props.listing.slug), { type }).catch(() => {});
};

/* ---------- compact gallery ---------- */
const coverIndex = Math.max(0, props.listing.media.findIndex((m) => m.is_cover));
const cover = computed(() => props.listing.media[coverIndex]);
const location = computed(() => [props.listing.locality, props.listing.county].filter(Boolean).join(', '));

const shareCopied = ref(false);
const shareListing = async () => {
    const shareData = { title: props.listing.title, url: window.location.href };
    if (navigator.share) {
        try { await navigator.share(shareData); } catch { /* cancelled */ }
        return;
    }
    await navigator.clipboard.writeText(window.location.href);
    shareCopied.value = true;
    setTimeout(() => { shareCopied.value = false; }, 2000);
};

/* ---------- phone screen ---------- */
const slide = ref(0);
const slider = ref(null);
// Wraps around, so either arrow walks through every photo.
const goToSlide = (index) => {
    const count = props.listing.media.length;
    slider.value.scrollTo({ left: ((index + count) % count) * slider.value.clientWidth, behavior: 'smooth' });
};
const onSlide = (event) => {
    slide.value = Math.round(event.target.scrollLeft / event.target.clientWidth);
};

const pastCover = ref(false);
const onScroll = () => {
    pastCover.value = window.scrollY > 160;
};
onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});
onUnmounted(() => window.removeEventListener('scroll', onScroll));

/* ---------- section links ---------- */
const sections = computed(() => [
    { id: 'despre', label: 'Despre' },
    ...(props.listing.benefits.length ? [{ id: 'servicii', label: 'Ce include' }] : []),
    { id: 'recenzii', label: 'Recenzii', count: props.listing.reviews_count },
]);

// Links from notifications (e.g. "vezi răspunsul") land straight on the reviews.
onMounted(() => {
    if (window.location.hash === '#recenzii') document.getElementById('recenzii')?.scrollIntoView();
});

/* ---------- gallery / lightbox ---------- */

const lightboxIndex = ref(null);
const activeLightboxMedia = computed(() => (lightboxIndex.value !== null ? props.listing.media[lightboxIndex.value] : null));
const openLightbox = (index) => { lightboxIndex.value = index; };
const closeLightbox = () => { lightboxIndex.value = null; };
const nextMedia = () => { lightboxIndex.value = (lightboxIndex.value + 1) % props.listing.media.length; };
const prevMedia = () => { lightboxIndex.value = (lightboxIndex.value - 1 + props.listing.media.length) % props.listing.media.length; };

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

const reviewForm = useForm({ rating: 0, comment: '' });
const hoverRating = ref(0);
const ratingLabels = ['', 'Slab', 'Așa și așa', 'Bine', 'Foarte bine', 'Excelent'];
const shownRating = computed(() => hoverRating.value || reviewForm.rating);

const submitReview = () => {
    reviewForm.post(route('listings.reviews.store', props.listing.slug), {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset(),
    });
};

const reviewStatusCopy = {
    pending: 'Recenzia ta a fost trimisă și apare public după verificare.',
    approved: 'Recenzia ta este publică. Îți mulțumim!',
    rejected: 'Recenzia ta nu a îndeplinit regulile de publicare.',
};
const visibleReviews = computed(() => (
    reviewsExpanded.value ? props.listing.reviews : props.listing.reviews.slice(0, 3)
));

const ratingCounts = computed(() => {
    const counts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
    props.listing.reviews.forEach((review) => { counts[review.rating] = (counts[review.rating] ?? 0) + 1; });
    return counts;
});
const ratingPct = (star) => (props.listing.reviews.length
    ? Math.round((ratingCounts.value[star] / props.listing.reviews.length) * 100)
    : 0);

/* ---------- contact panel ---------- */
// Message button: clients who can message open the in-app chat, guests go to login,
// anyone else falls back to the contact card.
const canDirectMessage = computed(() => !isGuest() && can().submitQuoteRequest && props.canMessage);
const messageHref = computed(() => {
    if (canDirectMessage.value) return route('listings.messages.open', props.listing.slug);
    return isGuest() ? '/login' : '#contact';
});

const card = 'rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7';
const iconButton = 'flex h-10 w-10 items-center justify-center rounded-full border border-ivt-line bg-white transition-colors hover:border-primary hover:text-primary';
// On the phone bar once it turns into the app header.
const darkIconButton = 'flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white';
</script>

<template>
    <ClientLayout :title="$page.props.seo?.full_title ?? listing.title">
        <!-- Phones: swipeable photos with the details on a sheet over them. -->
        <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:hidden">
            <div
                class="fixed inset-x-0 top-0 z-30 flex items-center gap-3 px-4 pb-3 pt-[calc(env(safe-area-inset-top)+0.75rem)] transition-colors duration-200"
                :class="pastCover && 'bg-primary-deep shadow-ivt-soft'"
            >
                <button type="button" class="pressable flex h-10 w-10 flex-none items-center justify-center rounded-full" :class="pastCover ? 'bg-white/10 text-white' : 'bg-white text-ivt-ink shadow-ivt-soft ring-1 ring-ivt-line'" aria-label="Înapoi" @click="goBack">
                    <IconCaretLeft class="h-5 w-5" stroke-width="2.5" />
                </button>
                <p class="min-w-0 flex-1 truncate font-display text-[20px] font-semibold text-white transition-opacity duration-200" :class="!pastCover && 'opacity-0'" aria-hidden="true">{{ listing.title }}</p>
                <span v-if="shareCopied" class="flex-none rounded-full bg-ivt-ink px-3 py-1.5 text-xs font-medium text-white" role="status">Link copiat</span>
                <button type="button" aria-label="Distribuie anunțul" :class="pastCover ? darkIconButton : [iconButton, 'shadow-ivt-soft']" class="pressable flex-none" @click="shareListing">
                    <IconShare class="h-[18px] w-[18px]" />
                </button>
                <button
                    type="button"
                    :aria-label="isFavorited ? 'Elimină de la favorite' : 'Salvează'"
                    :class="pastCover ? darkIconButton : [iconButton, 'shadow-ivt-soft', isFavorited ? 'text-primary' : 'text-ivt-ink']"
                    class="pressable flex-none"
                    @click="toggleFavorite"
                >
                    <IconHeartFilled v-if="isFavorited" class="h-[18px] w-[18px]" />
                    <IconHeart v-else class="h-[18px] w-[18px]" />
                </button>
            </div>

            <div class="relative">
                <div v-if="listing.media.length" ref="slider" class="flex aspect-[16/10] max-h-[40vh] w-full snap-x snap-mandatory overflow-x-auto bg-ivt-paper-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" @scroll.passive="onSlide">
                    <button
                        v-for="(media, index) in listing.media"
                        :key="media.id"
                        type="button"
                        class="h-full w-full flex-none snap-center"
                        :aria-label="`Deschide ${media.type === 'video' ? 'videoclipul' : 'fotografia'} ${index + 1}`"
                        @click="openLightbox(index)"
                    >
                        <img v-if="media.type !== 'video'" :src="media.url" :alt="listing.title" :loading="index ? 'lazy' : 'eager'" class="h-full w-full object-cover" />
                        <span v-else class="flex h-full w-full items-center justify-center bg-ivt-ink"><IconPlayCircle class="h-14 w-14 text-white/80" /></span>
                    </button>
                </div>
                <div v-else class="flex aspect-[16/10] max-h-[40vh] w-full items-center justify-center bg-brand-soft">
                    <component :is="categoryIcon(listing.category_slug)" class="h-16 w-16 text-primary/40" />
                </div>
                <template v-if="listing.media.length > 1">
                    <button type="button" class="pressable absolute left-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-ivt-ink/25 text-white/90 backdrop-blur-sm" aria-label="Fotografia anterioară" @click="goToSlide(slide - 1)">
                        <IconCaretLeft class="h-4 w-4" stroke-width="2.5" />
                    </button>
                    <button type="button" class="pressable absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-ivt-ink/25 text-white/90 backdrop-blur-sm" aria-label="Fotografia următoare" @click="goToSlide(slide + 1)">
                        <IconCaretRight class="h-4 w-4" stroke-width="2.5" />
                    </button>
                </template>
                <span v-if="listing.media.length > 1" class="pointer-events-none absolute bottom-10 right-4 rounded-full bg-ivt-ink/70 px-2.5 py-1 text-xs font-semibold tabular-nums text-white">{{ slide + 1 }} / {{ listing.media.length }}</span>
            </div>

            <div class="relative -mt-7 rounded-t-[32px] bg-white px-5 pt-6">
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('categories.show', listing.category_slug)" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1.5 text-xs font-bold text-primary">
                        <component :is="categoryIcon(listing.category_slug)" class="h-3.5 w-3.5" /> {{ listing.category }}
                    </Link>
                    <span v-if="listing.is_featured" class="rounded-full bg-ivt-accent-bright px-3 py-1.5 text-[10.5px] font-bold uppercase tracking-[0.07em] text-ivt-accent-ink">Premium</span>
                </div>
                <h1 class="mt-3 break-words font-display text-[30px] !font-extrabold leading-[1.1] text-ivt-ink">{{ listing.title }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-ivt-ink-soft">
                    <span v-if="location" class="inline-flex items-center gap-1.5"><IconMapPin class="h-4 w-4 text-primary" /> {{ location }}</span>
                    <a v-if="listing.rating" href="#recenzii" class="inline-flex items-center gap-1.5 font-semibold text-ivt-ink">
                        <IconStarFilled class="h-4 w-4 text-ivt-accent-bright" /> {{ listing.rating }}
                        <span class="font-normal text-ivt-ink-soft">· {{ listing.reviews_count }} recenzii</span>
                    </a>
                    <span class="inline-flex items-center gap-1.5"><IconEye class="h-4 w-4 text-ivt-ink-faint" /> {{ listing.views_count }} vizualizări</span>
                </div>
                <p class="mt-4 font-display text-[24px] font-bold text-primary">{{ formatListingPrice(listing) }}</p>
            </div>
        </div>

        <!-- Desktop -->
        <div class="mb-4 hidden items-center justify-between gap-3 lg:flex">
            <nav class="flex min-w-0 flex-wrap items-center gap-2 text-[13px] text-ivt-ink-soft" aria-label="Breadcrumb">
                <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                <span class="text-ivt-ink-soft/40">/</span>
                <Link :href="route('categories.index')" class="transition-colors hover:text-primary">Categorii</Link>
                <span class="text-ivt-ink-soft/40">/</span>
                <Link :href="route('categories.show', listing.category_slug)" class="transition-colors hover:text-primary">{{ listing.category }}</Link>
            </nav>

            <div class="flex flex-none items-center gap-2">
                <span v-if="shareCopied" class="rounded-full bg-ivt-ink px-3 py-1.5 text-xs font-medium text-white" role="status">Link copiat</span>
                <button type="button" aria-label="Distribuie anunțul" :class="iconButton" @click="shareListing">
                    <IconShare class="h-[18px] w-[18px]" />
                </button>
                <button
                    type="button"
                    :aria-label="isFavorited ? 'Elimină de la favorite' : 'Salvează'"
                    :class="[iconButton, isFavorited ? 'text-primary' : 'text-ivt-ink']"
                    @click="toggleFavorite"
                >
                    <IconHeartFilled v-if="isFavorited" class="h-[18px] w-[18px]" />
                    <IconHeart v-else class="h-[18px] w-[18px]" />
                </button>
            </div>
        </div>

        <!-- Hero: small photos next to the essentials -->
        <header class="relative hidden lg:block overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-4 text-ivt-on-dark sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-violet/30 blur-3xl"></div>
            <div class="relative flex flex-col gap-5 lg:flex-row lg:gap-7">
                <div class="w-full flex-none lg:w-72">
                    <button
                        v-if="cover"
                        type="button"
                        class="group relative block aspect-[16/10] w-full overflow-hidden rounded-2xl bg-white/10 ring-1 ring-white/15 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/40 lg:aspect-[4/3]"
                        aria-label="Deschide galeria"
                        @click="openLightbox(coverIndex)"
                    >
                        <img v-if="cover.type !== 'video'" :src="cover.url" :alt="listing.title" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                        <span v-else class="flex h-full w-full items-center justify-center bg-ivt-ink"><IconPlayCircle class="h-12 w-12 text-white/80" /></span>
                        <span v-if="listing.media.length > 1" class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-ivt-ink/70 px-2.5 py-1 text-xs font-semibold text-white">
                            <IconImage class="h-3.5 w-3.5" /> {{ listing.media.length }}
                        </span>
                    </button>
                    <div v-else class="flex aspect-[16/10] w-full items-center justify-center rounded-2xl bg-white/10 lg:aspect-[4/3]">
                        <component :is="categoryIcon(listing.category_slug)" class="h-12 w-12 text-ivt-on-dark-dim" />
                    </div>

                    <div v-if="listing.media.length > 1" class="mt-2 flex gap-2 overflow-x-auto p-0.5 [scrollbar-width:thin]">
                        <button
                            v-for="(media, index) in listing.media"
                            :key="media.id"
                            type="button"
                            class="h-12 w-16 flex-none overflow-hidden rounded-lg bg-white/10 opacity-75 ring-1 ring-white/15 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            :aria-label="`Deschide ${media.type === 'video' ? 'videoclipul' : 'fotografia'} ${index + 1}`"
                            @click="openLightbox(index)"
                        >
                            <img v-if="media.type !== 'video'" :src="media.url" alt="" loading="lazy" class="h-full w-full object-cover" />
                            <span v-else class="flex h-full w-full items-center justify-center bg-ivt-ink"><IconPlayCircle class="h-5 w-5 text-white/80" /></span>
                        </button>
                    </div>
                </div>

                <div class="flex min-w-0 flex-1 flex-col">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">
                            <component :is="categoryIcon(listing.category_slug)" class="h-3.5 w-3.5" /> {{ listing.category }}
                        </span>
                        <span v-if="listing.is_featured" class="rounded-full bg-primary px-3 py-1 text-[10.5px] font-bold uppercase tracking-[0.07em] text-white">Premium</span>
                    </div>
                    <h1 class="mt-3 break-words font-display text-2xl font-semibold leading-tight tracking-tight !text-white sm:text-4xl">{{ listing.title }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-ivt-on-dark-dim">
                        <span v-if="location" class="inline-flex items-center gap-1.5"><IconMapPin class="h-4 w-4" /> {{ location }}</span>
                        <a v-if="listing.rating" href="#recenzii" class="inline-flex items-center gap-1.5 font-semibold text-white">
                            <IconStarFilled class="h-4 w-4 text-warning-400" /> {{ listing.rating }}
                            <span class="font-normal text-ivt-on-dark-dim">· {{ listing.reviews_count }} recenzii</span>
                        </a>
                        <span class="inline-flex items-center gap-1.5"><IconEye class="h-4 w-4" /> {{ listing.views_count }} vizualizări</span>
                    </div>

                    <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-t border-white/10 pt-5 lg:mt-auto">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ivt-on-dark-dim">Preț</p>
                            <p class="font-display text-2xl font-bold text-white">{{ formatListingPrice(listing) }}</p>
                        </div>
                        <component
                            :is="canDirectMessage || isGuest() ? Link : 'a'"
                            :href="messageHref"
                            class="max-lg:hidden inline-flex items-center gap-2 whitespace-nowrap rounded-full bg-primary px-6 py-3 text-sm font-semibold text-white shadow-glow-primary transition-colors hover:bg-primary-bright"
                        >
                            <IconChatText class="h-4 w-4" /> Trimite mesaj
                        </component>
                    </div>
                </div>
            </div>
        </header>

        <div class="mt-4 grid grid-cols-1 items-start gap-6 lg:mt-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <!-- Main column -->
            <div class="min-w-0 space-y-6">
                <nav class="flex gap-2 overflow-x-auto max-lg:sticky max-lg:top-[calc(env(safe-area-inset-top)+3.5rem)] max-lg:z-20 max-lg:-mx-4 max-lg:bg-white max-lg:px-4 max-lg:py-2 sm:max-lg:-mx-6 sm:max-lg:px-6 max-lg:[scrollbar-width:none]" aria-label="Secțiuni">
                    <a
                        v-for="section in sections"
                        :key="section.id"
                        :href="`#${section.id}`"
                        class="inline-flex flex-none items-center gap-2 rounded-full border border-ivt-line bg-white px-4 py-2 text-sm font-semibold text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary"
                    >
                        {{ section.label }}
                        <span v-if="section.count !== undefined" class="rounded-full bg-ivt-paper-2 px-1.5 text-[11px] font-bold tabular-nums">{{ section.count }}</span>
                    </a>
                </nav>

                <section id="despre" class="scroll-mt-32" :class="card">
                    <h2 class="mb-4 font-display text-xl text-ivt-ink">Despre serviciu</h2>
                    <RichContent v-if="listing.description_html" :html="listing.description_html" class="text-[15px] leading-[1.8] text-ivt-ink-soft" />
                    <RichContent v-else-if="listing.provider.description_html" :html="listing.provider.description_html" class="text-[15px] leading-[1.8] text-ivt-ink-soft" />
                    <p v-else class="text-sm text-ivt-ink-faint">Furnizorul nu a adăugat încă o descriere.</p>
                </section>

                <section v-if="listing.benefits.length" id="servicii" class="scroll-mt-32" :class="card">
                    <h2 class="font-display text-xl text-ivt-ink">Ce include</h2>
                    <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                        <li v-for="benefit in listing.benefits" :key="benefit" class="flex items-start gap-3 rounded-2xl bg-ivt-paper-2/60 px-4 py-3 text-sm text-ivt-ink">
                            <span class="mt-0.5 flex h-5 w-5 flex-none items-center justify-center rounded-full bg-primary/10 text-primary">
                                <IconCheck class="h-3 w-3" stroke-width="3" />
                            </span>
                            <span class="min-w-0 break-words">{{ benefit }}</span>
                        </li>
                    </ul>
                    <p class="mt-4 text-xs text-ivt-ink-faint">Prețurile pot varia în funcție de dată și locație.</p>
                </section>

                <!-- Reviews -->
                <section id="recenzii" class="scroll-mt-32" :class="card">
                    <h2 class="mb-5 font-display text-xl text-ivt-ink">Recenzii</h2>

                    <!-- Leave a review -->
                    <form
                        v-if="reviewState.can_review"
                        class="mb-7 rounded-3xl bg-white p-6 ring-1 ring-primary/20"
                        @submit.prevent="submitReview"
                    >
                        <p class="font-display text-lg text-ivt-ink">Cum a fost experiența ta?</p>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Ai discutat cu {{ listing.provider.company_name }}, deci ne poți spune cum a decurs.</p>

                        <div class="mt-4 flex items-center gap-3" role="radiogroup" aria-label="Rating">
                            <div class="flex gap-1" @mouseleave="hoverRating = 0">
                                <button
                                    v-for="n in 5"
                                    :key="n"
                                    type="button"
                                    role="radio"
                                    :aria-checked="reviewForm.rating === n"
                                    :aria-label="`${n} din 5 stele`"
                                    class="rounded-md p-0.5 transition-transform duration-100 hover:scale-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                    @mouseenter="hoverRating = n"
                                    @click="reviewForm.rating = n"
                                >
                                    <IconStarFilled class="h-8 w-8 transition-colors duration-100" :class="n <= shownRating ? 'text-primary' : 'text-ivt-line'" />
                                </button>
                            </div>
                            <span class="text-sm font-medium text-ivt-ink-soft">{{ ratingLabels[shownRating] }}</span>
                        </div>
                        <p v-if="reviewForm.errors.rating" class="mt-1 text-xs text-danger-600">{{ reviewForm.errors.rating }}</p>

                        <label for="review-comment" class="sr-only">Comentariu</label>
                        <textarea
                            id="review-comment"
                            v-model="reviewForm.comment"
                            rows="4"
                            maxlength="2000"
                            placeholder="Povestește pe scurt ce ți-a plăcut sau ce ar putea fi mai bine (opțional)"
                            class="mt-4 w-full rounded-2xl border-ivt-line text-sm text-ivt-ink placeholder:text-ivt-ink-soft/60 focus:border-primary focus:ring-primary"
                        ></textarea>
                        <p v-if="reviewForm.errors.comment" class="mt-1 text-xs text-danger-600">{{ reviewForm.errors.comment }}</p>

                        <div class="mt-4 flex items-center justify-between gap-3">
                            <span class="text-xs text-ivt-ink-soft">Recenzia apare public după o scurtă verificare.</span>
                            <button
                                type="submit"
                                :disabled="reviewForm.processing || !reviewForm.rating"
                                class="rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-primary/25 transition-all duration-200 hover:brightness-110 hover:shadow-glow-blue disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none"
                            >
                                Trimite recenzia
                            </button>
                        </div>
                    </form>

                    <div v-else-if="reviewState.my_review" class="mb-7 flex items-start gap-3 rounded-3xl bg-primary/5 p-5 ring-1 ring-primary/10">
                        <span class="flex flex-none items-center gap-1 rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-ivt-ink ring-1 ring-ivt-line">
                            <IconStarFilled class="h-3.5 w-3.5 text-primary" /> {{ reviewState.my_review.rating }}
                        </span>
                        <p class="text-sm text-ivt-ink-soft">{{ reviewStatusCopy[reviewState.my_review.status] }}</p>
                    </div>

                    <div v-if="!listing.reviews.length" class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-ivt-line bg-white px-5 py-14 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <IconStarFilled class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-medium text-ivt-ink">Nicio recenzie încă</p>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Acest furnizor nu a primit încă recenzii.</p>
                    </div>

                    <template v-else>
                        <div class="mb-7 flex flex-wrap items-center gap-9 rounded-3xl bg-primary/5 p-7 ring-1 ring-primary/10">
                            <div class="text-center">
                                <p class="font-display text-5xl text-ivt-ink">{{ listing.rating }}</p>
                                <div class="mt-1 flex justify-center gap-0.5 text-primary">
                                    <IconStarFilled v-for="n in 5" :key="n" class="h-4 w-4" :class="n > Math.round(listing.rating) && 'text-ivt-line'" />
                                </div>
                                <p class="mt-1.5 text-xs text-ivt-ink-soft">din {{ listing.reviews_count }} recenzii</p>
                            </div>
                            <div class="min-w-[220px] flex-1 space-y-2">
                                <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-2.5 text-xs text-ivt-ink-soft">
                                    <span class="w-6">{{ star }}★</span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-white">
                                        <span class="block h-full rounded-full bg-primary" :style="{ width: ratingPct(star) + '%' }" />
                                    </span>
                                    <span class="w-8 text-right">{{ ratingPct(star) }}%</span>
                                </div>
                            </div>
                        </div>

                        <ul class="space-y-3">
                            <li v-for="review in visibleReviews" :key="review.id" class="rounded-3xl bg-white p-5 ring-1 ring-ivt-line">
                                <div class="mb-2 flex items-center gap-3">
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary-bright text-xs font-semibold text-white">
                                        {{ initials(review.author) }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ivt-ink">{{ review.author }}</p>
                                        <p class="text-xs text-ivt-ink-soft">{{ review.created_at }}</p>
                                    </div>
                                    <span class="flex flex-none items-center gap-1 rounded-full bg-primary/5 px-2.5 py-1 text-xs font-semibold text-ivt-ink">
                                        <IconStarFilled class="h-3.5 w-3.5 text-primary" /> {{ review.rating }}
                                    </span>
                                </div>
                                <p v-if="review.comment" class="text-sm leading-relaxed text-ivt-ink-soft">{{ review.comment }}</p>
                                <div v-if="review.provider_reply" class="mt-3 rounded-2xl bg-primary/5 p-4">
                                    <p class="text-xs font-semibold text-ivt-ink">
                                        Răspuns de la {{ listing.provider.company_name }}
                                        <span class="font-normal text-ivt-ink-soft">· {{ review.provider_replied_at }}</span>
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ivt-ink-soft">{{ review.provider_reply }}</p>
                                </div>
                            </li>
                        </ul>

                        <button
                            v-if="listing.reviews.length > 3"
                            type="button"
                            @click="reviewsExpanded = !reviewsExpanded"
                            class="mt-4 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-ivt-ink ring-1 ring-ivt-line transition-colors duration-150 hover:text-primary hover:ring-primary/40"
                        >
                            {{ reviewsExpanded ? 'Arată mai puține' : `Vezi toate cele ${listing.reviews.length} recenzii` }}
                        </button>
                    </template>
                </section>
            </div>

            <!-- Sidebar -->
            <aside class="lg:sticky lg:top-32">
                <div class="space-y-4">
                    <div id="contact" class="scroll-mt-32 overflow-hidden rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft">
                        <!-- Header -->
                        <div class="relative overflow-hidden bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night px-6 pb-12 pt-6 text-white">
                            <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl" />
                            <div class="pointer-events-none absolute -bottom-16 -left-8 h-36 w-36 rounded-full bg-white/10 blur-2xl" />

                            <div class="relative flex items-center gap-4">
                                <span class="flex h-14 w-14 flex-none items-center justify-center overflow-hidden rounded-2xl bg-white/15 text-base font-bold ring-2 ring-white/30 backdrop-blur">
                                    <img v-if="listing.provider.logo_url" :src="listing.provider.logo_url" class="h-full w-full object-cover" alt="" />
                                    <template v-else>{{ initials(listing.provider.company_name) }}</template>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/70">Contactează furnizorul</p>
                                    <h3 class="truncate font-display text-xl leading-tight !text-white">{{ listing.provider.company_name }}</h3>
                                    <p v-if="listing.provider.is_verified" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-white/85" title="CUI confirmat la ANAF">
                                        <IconSealCheck class="h-4 w-4" /> Firmă verificată ANAF
                                    </p>
                                    <p v-if="listing.provider.response_time_label" class="mt-1 flex items-center gap-1 text-xs font-medium text-white/85">
                                        <IconClock class="h-3.5 w-3.5" /> {{ listing.provider.response_time_label }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="relative -mt-6 space-y-4 rounded-t-3xl bg-white p-6">
                            <RequestForm
                                v-if="canMessage"
                                :listings="[{ slug: listing.slug, title: listing.title }]"
                                :provider-name="listing.provider.company_name"
                                :event-types="eventTypes"
                                :unavailable-dates="unavailableDates"
                            />

                            <div v-if="listing.provider.phone || listing.provider.email" class="space-y-2.5">
                                <a
                                    v-if="listing.provider.phone"
                                    :href="`tel:${listing.provider.phone}`"
                                    @click="trackClick('phone_click')"
                                    class="group flex items-center gap-3 rounded-2xl bg-brand p-3 text-white shadow-lg shadow-primary/25 transition-all duration-200 hover:-translate-y-0.5 hover:brightness-110 hover:shadow-glow-blue hover:shadow-xl hover:shadow-primary/30"
                                >
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-white/15"><IconPhone class="h-5 w-5" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-medium uppercase tracking-[0.08em] text-white/70">Sună acum</span>
                                        <span class="block truncate text-sm font-semibold">{{ listing.provider.phone }}</span>
                                    </span>
                                    <IconCaretRight class="h-4 w-4 flex-none text-white/60 transition-transform duration-200 group-hover:translate-x-0.5" />
                                </a>
                                <a
                                    v-if="listing.provider.email"
                                    :href="`mailto:${listing.provider.email}`"
                                    @click="trackClick('email_click')"
                                    class="group flex items-center gap-3 rounded-2xl p-3 ring-1 ring-ivt-line transition-all duration-200 hover:bg-primary/5 hover:ring-primary/30"
                                >
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary"><IconEnvelope class="h-5 w-5" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-medium uppercase tracking-[0.08em] text-ivt-ink-soft">Email</span>
                                        <span class="block truncate text-sm font-semibold text-ivt-ink">{{ listing.provider.email }}</span>
                                    </span>
                                    <IconCaretRight class="h-4 w-4 flex-none text-ivt-ink-soft/50 transition-transform duration-200 group-hover:translate-x-0.5" />
                                </a>
                            </div>

                            <a v-if="listing.provider.website" :href="listing.provider.website" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 text-sm font-medium text-ivt-ink-soft transition-colors duration-150 hover:text-primary">
                                <IconGlobe class="h-4 w-4" /> {{ listing.provider.website }}
                            </a>
                        </div>
                    </div>

                    <!-- Availability check -->
                    <div v-if="listing.shows_availability" class="rounded-3xl bg-white p-6 ring-1 ring-ivt-line">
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
                        <p
                            v-if="checkDate"
                            class="mt-3 flex items-center gap-2 rounded-xl px-3 py-2.5 text-[13.5px] font-medium"
                            :class="dateIsAvailable ? 'bg-success-50 text-success-700' : 'bg-danger-50 text-danger-700'"
                        >
                            <IconCheck v-if="dateIsAvailable" class="h-4 w-4" />
                            <IconX v-else class="h-4 w-4" />
                            {{ dateIsAvailable ? 'Disponibil în această dată' : 'Ocupat în această dată' }}
                        </p>
                        <p v-if="listing.availability_note" class="mt-3 whitespace-pre-line break-words text-[13px] leading-relaxed text-ivt-ink-soft">{{ listing.availability_note }}</p>
                    </div>

                </div>
            </aside>
        </div>

        <!-- Similar listings -->
        <div v-if="related.length" class="mt-12 border-t border-ivt-line pt-10">
            <h2 class="mb-6 font-display text-2xl text-ivt-ink">Furnizori similari{{ listing.locality ? ` în ${listing.locality}` : '' }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                <ListingCard v-for="item in related" :key="item.id" :listing="item" :show-favorite="false" />
            </div>
        </div>

        <!-- Mobile action bar -->
        <div class="fixed inset-x-3 bottom-[calc(var(--tabbar-h)+0.25rem)] z-30 mx-auto max-w-md rounded-[26px] bg-white/95 p-2 shadow-ivt-deep ring-1 ring-ivt-ink/[0.06] backdrop-blur-xl lg:hidden">
            <div class="flex items-center gap-2">
                <a
                    v-if="listing.provider.phone"
                    :href="`tel:${listing.provider.phone}`"
                    class="pressable flex h-12 w-12 flex-none items-center justify-center rounded-full bg-ivt-ink text-white"
                    aria-label="Sună furnizorul"
                    @click="trackClick('phone_click')"
                >
                    <IconPhone class="h-5 w-5" />
                </a>
                <p class="min-w-0 flex-1 truncate px-2 font-display text-[16px] font-bold text-ivt-ink">{{ formatListingPrice(listing) }}</p>
                <RequestForm
                    v-if="canMessage"
                    :listings="[{ slug: listing.slug, title: listing.title }]"
                    :provider-name="listing.provider.company_name"
                    :event-types="eventTypes"
                    :unavailable-dates="unavailableDates"
                    label="Cerere"
                    button-class="pressable flex h-12 flex-none items-center rounded-full px-4 text-sm font-semibold text-primary ring-1 ring-primary/30"
                />
                <component :is="canDirectMessage || isGuest() ? Link : 'a'" :href="messageHref" class="btn-brand h-12 flex-none px-6 text-sm">
                    <IconChatText class="h-4 w-4" /> Mesaj
                </component>
            </div>
        </div>

        <!-- Room for the action bar, so it never covers the last card. -->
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
                    v-if="listing.media.length > 1"
                    type="button"
                    @click="prevMedia"
                    aria-label="Fotografia anterioară"
                    class="absolute left-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors duration-150 hover:bg-white/20 sm:left-8"
                >
                    <IconCaretLeft class="h-6 w-6" />
                </button>
                <button
                    v-if="listing.media.length > 1"
                    type="button"
                    @click="nextMedia"
                    aria-label="Fotografia următoare"
                    class="absolute right-3 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors duration-150 hover:bg-white/20 sm:right-8"
                >
                    <IconCaretRight class="h-6 w-6" />
                </button>
                <video v-if="activeLightboxMedia?.type === 'video'" :src="activeLightboxMedia.url" controls autoplay class="max-h-[85vh] max-w-full rounded-2xl" />
                <img v-else :src="activeLightboxMedia?.url" :alt="listing.title" class="max-h-[85vh] max-w-full rounded-2xl object-contain" />
                <span class="absolute bottom-5 left-1/2 -translate-x-1/2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white">{{ lightboxIndex + 1 }} / {{ listing.media.length }}</span>
            </div>
        </Teleport>
    </ClientLayout>
</template>
