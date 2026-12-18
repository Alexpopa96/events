<script setup>
import PromotedBadge from '@/Components/PromotedBadge.vue';
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconHeart, IconHeartFilled, IconStarFilled } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useFavoriteToggle } from '@/Composables/useFavoriteToggle';

const props = defineProps({
    listing: { type: Object, required: true },
    favorited: { type: Boolean, default: false },
    categorySlug: { type: String, default: null },
});

const { isFavorited, toggle: toggleFavorite } = useFavoriteToggle(props.listing.slug, props.favorited, null, props.listing.cover_url);

const location = (listing) => [listing.locality, listing.county].filter(Boolean).join(', ');
const imageLoaded = ref(false);
</script>

<template>
    <article class="group relative min-w-0">
        <Link :href="route('listings.show', listing.slug)" class="block rounded-2xl focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/30">
            <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-ivt-paper-2">
                <div v-if="listing.cover_url && !imageLoaded" class="absolute inset-0 animate-pulse bg-ivt-paper-3" />
                <img
                    v-if="listing.cover_url"
                    :src="listing.cover_url"
                    alt=""
                    loading="lazy"
                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                    :class="{ 'opacity-0': !imageLoaded }"
                    @load="imageLoaded = true"
                    @error="imageLoaded = true"
                />
                <div v-else class="flex h-full w-full items-center justify-center">
                    <component :is="categoryIcon(categorySlug)" class="h-9 w-9 text-primary/30" />
                </div>
                <span v-if="listing.is_featured" class="absolute left-2 top-2 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-ivt-ink">Premium</span>
                <PromotedBadge v-if="listing.is_promoted" :date="listing.promoted_date" :class="['absolute left-2', listing.is_featured ? 'top-10' : 'top-2']" />
            </div>

            <div class="pt-2.5">
                <h3 class="line-clamp-2 break-words text-sm font-semibold leading-snug text-ivt-ink group-hover:text-primary sm:text-[15px]">{{ listing.title }}</h3>
                <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs text-ivt-ink-soft sm:text-[13px]">
                    <span class="truncate">{{ location(listing) || listing.provider?.company_name }}</span>
                    <span v-if="listing.rating" class="flex flex-none items-center gap-0.5">
                        · <IconStarFilled class="h-3.5 w-3.5 text-ivt-accent-bright" /> {{ listing.rating }}
                    </span>
                </p>
                <p class="mt-1 text-sm font-bold text-ivt-ink sm:text-[15px]">{{ formatListingPrice(listing) }}</p>
            </div>
        </Link>

        <button
            type="button"
            class="pressable absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 shadow-sm backdrop-blur transition-colors hover:text-primary"
            :class="isFavorited ? 'text-primary' : 'text-ivt-ink-soft'"
            :aria-label="isFavorited ? 'Elimină de la favorite' : 'Adaugă la favorite'"
            @click="toggleFavorite"
        >
            <IconHeartFilled v-if="isFavorited" class="h-4 w-4" />
            <IconHeart v-else class="h-4 w-4" />
        </button>
    </article>
</template>
