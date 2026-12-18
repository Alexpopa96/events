<script setup>
import DiscountBadge from '@/Components/DiscountBadge.vue';
import PromotedBadge from '@/Components/PromotedBadge.vue';
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconCheck, IconHeart, IconMapPin, IconHeartFilled, IconScale, IconShieldCheck, IconStarFilled } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useFavoriteToggle } from '@/Composables/useFavoriteToggle';
import { useCompare } from '@/Composables/useCompare';

const props = defineProps({
    listing: { type: Object, required: true },
    favorited: { type: Boolean, default: false },
    showFavorite: { type: Boolean, default: true },
    showCompare: { type: Boolean, default: true },
});

const compare = useCompare();
const inCompare = computed(() => compare.has(props.listing.slug));
const compareBlocked = computed(() => !inCompare.value && compare.full.value);

const emit = defineEmits(['favorite-toggled']);

const { isFavorited, toggle: toggleFavorite } = useFavoriteToggle(
    props.listing.slug,
    props.favorited,
    (favorited) => emit('favorite-toggled', { id: props.listing.id, favorited }),
    props.listing.cover_url,
);

const location = (listing) => [listing.locality, listing.county].filter(Boolean).join(', ');


const imageLoaded = ref(false);
</script>

<template>
    <div v-spotlight class="ring-gradient group relative flex flex-col overflow-hidden rounded-[24px] border border-ivt-line bg-white font-invita sm:p-2 shadow-ivt-soft transition-all duration-300 hover:-translate-y-1.5 hover:border-transparent hover:shadow-ivt-deep">
        <Link :href="route('listings.show', listing.slug)" class="relative block aspect-[3/4] overflow-hidden rounded-[23px] sm:aspect-[4/3] sm:rounded-[18px] bg-gradient-to-br from-ivt-paper-2 to-ivt-paper-3">
            <div v-if="listing.cover_url && !imageLoaded" class="absolute inset-0 animate-pulse bg-ivt-paper-3" />
            <img
                v-if="listing.cover_url"
                :src="listing.cover_url"
                :alt="listing.title"
                class="h-full w-full object-cover transition-all duration-500 group-hover:scale-105"
                :class="{ 'opacity-0': !imageLoaded }"
                @load="imageLoaded = true"
                @error="imageLoaded = true"
            />
            <div v-else class="flex h-full w-full items-center justify-center">
                <component :is="categoryIcon(listing.category_slug)" class="h-10 w-10 text-ivt-blue/40" />
            </div>

            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/30 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100" />

            <!-- Phones: poster card, the details sit on the photo. -->
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ivt-ink-deep via-ivt-ink-deep/40 via-40% to-transparent to-70% sm:hidden" />

            <span v-if="listing.is_featured" class="absolute left-3 top-3 rounded-full bg-brand px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.1em] text-white shadow-glow-primary">
                Recomandat
            </span>
            <PromotedBadge v-if="listing.is_promoted" :date="listing.promoted_date" :class="['absolute left-3', listing.is_featured ? 'top-12' : 'top-3']" />
        </Link>

        <button
            v-if="showFavorite"
            type="button"
            @click="toggleFavorite"
            class="pressable absolute right-2.5 top-2.5 z-10 sm:right-5 sm:top-5 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ivt-ink-soft shadow-md backdrop-blur transition-all duration-150 hover:scale-110 hover:text-primary"
            :aria-label="isFavorited ? 'Elimină de la favorite' : 'Adaugă la favorite'"
        >
            <IconHeartFilled v-if="isFavorited" class="h-4 w-4 text-primary" />
            <IconHeart v-else class="h-4 w-4" />
        </button>

        <button
            v-if="showCompare"
            type="button"
            class="pressable absolute right-2.5 top-[3.4rem] z-10 flex h-9 w-9 sm:hidden items-center justify-center rounded-full shadow-md backdrop-blur transition-all duration-150 hover:scale-110 "
            :class="[inCompare ? 'bg-primary text-white' : 'bg-white/90 text-ivt-ink-soft hover:text-primary', compareBlocked && 'opacity-50']"
            :aria-pressed="inCompare"
            :aria-label="inCompare ? 'Scoate din comparație' : 'Adaugă la comparație'"
            :title="compareBlocked ? `Poți compara maximum ${compare.max} anunțuri` : (inCompare ? 'Scoate din comparație' : 'Compară')"
            @click.prevent="compare.toggle(listing)"
        >
            <IconScale class="h-4 w-4" />
        </button>

        <div class="flex flex-1 flex-col px-3 pb-3 pt-4 max-sm:pointer-events-none max-sm:absolute max-sm:inset-x-0 max-sm:bottom-0">
            <div class="mb-2 inline-flex w-fit items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-blue max-sm:mb-1 max-sm:text-ivt-accent-light">
                <component :is="categoryIcon(listing.category_slug)" class="h-3.5 w-3.5" />
                {{ listing.category }}
            </div>

            <Link :href="route('listings.show', listing.slug)" class="font-display text-[17px] font-semibold leading-snug tracking-tight text-ivt-ink line-clamp-2 transition-colors duration-150 hover:text-primary max-sm:text-[16px] max-sm:text-white">
                {{ listing.title }}
            </Link>

            <DiscountBadge v-if="listing.discount_label" :label="listing.discount_label" class="mt-1.5" />

            <p v-if="location(listing)" class="mt-1.5 flex items-center gap-1 text-xs text-ivt-ink-soft max-sm:mt-1 max-sm:text-white/75">
                <IconMapPin class="h-3.5 w-3.5 flex-none" /> <span class="truncate">{{ location(listing) }}</span>
                <span v-if="listing.serves_nationwide" class="flex-none rounded-full bg-primary/10 px-1.5 py-px text-[10px] font-semibold text-primary max-sm:bg-white/20 max-sm:text-white">Toată țara</span>
            </p>

            <ul v-if="listing.benefits?.length" class="mt-2 space-y-1 max-sm:mt-1">
                <li v-for="(benefit, index) in listing.benefits.slice(0, 2)" :key="benefit" class="items-start gap-1.5 text-xs text-ivt-ink-soft max-sm:text-white/80" :class="index ? 'flex max-sm:hidden' : 'flex'">
                    <IconCheck class="mt-px h-3.5 w-3.5 flex-none text-primary max-sm:text-white" />
                    <span class="line-clamp-1">{{ benefit }}</span>
                </li>
            </ul>

            <p v-if="listing.provider?.company_name" class="mb-4 mt-2 flex items-center gap-1 truncate text-xs text-ivt-ink-faint max-sm:hidden">
                <span class="truncate">{{ listing.provider.company_name }}</span>
                <IconShieldCheck v-if="listing.verified" class="h-3.5 w-3.5 flex-none text-primary" title="Firmă verificată" />
            </p>

            <div class="mt-auto flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5 border-t border-ivt-line pt-3 max-sm:border-0 max-sm:pt-2">
                <span class="whitespace-nowrap font-display text-[15px] font-bold text-primary max-sm:rounded-full max-sm:bg-white max-sm:px-2.5 max-sm:py-1 max-sm:text-[13px] sm:text-[16px]">{{ formatListingPrice(listing) }}</span>
                <span v-if="listing.rating" class="inline-flex items-center gap-1 rounded-full bg-ivt-paper-2 px-2 py-1 text-xs font-semibold text-ivt-ink max-sm:bg-white/20 max-sm:text-white">
                    <IconStarFilled class="h-3.5 w-3.5 text-ivt-accent-bright" /> {{ listing.rating }}
                    <span v-if="listing.reviews_count" class="text-ivt-ink-faint max-sm:hidden">({{ listing.reviews_count }})</span>
                </span>
            </div>

            <button
                v-if="showCompare"
                type="button"
                class="pressable mt-3 hidden w-full items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-semibold ring-1 transition-colors sm:flex"
                :class="[inCompare ? 'bg-primary text-white ring-primary' : 'bg-white text-ivt-ink-soft ring-primary/20 hover:text-primary hover:ring-primary/40', compareBlocked && 'opacity-50']"
                :aria-pressed="inCompare"
                :title="compareBlocked ? `Poți compara maximum ${compare.max} anunțuri` : ''"
                @click.prevent="compare.toggle(listing)"
            >
                <IconScale class="h-3.5 w-3.5" /> {{ inCompare ? 'Adăugat la comparație' : 'Compară' }}
            </button>
        </div>
    </div>
</template>
