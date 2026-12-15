<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconHeartFilled } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useFavoriteToggle } from '@/Composables/useFavoriteToggle';

const props = defineProps({
    listing: { type: Object, required: true },
});

const emit = defineEmits(['favorite-toggled']);

const { toggle: toggleFavorite } = useFavoriteToggle(
    props.listing.slug,
    true,
    (favorited) => emit('favorite-toggled', { id: props.listing.id, favorited }),
    props.listing.cover_url,
);

const imageLoaded = ref(false);
</script>

<template>
    <div class="flex min-w-0 flex-col rounded-[28px] bg-white p-4 lg:p-5">
        <div class="flex items-center gap-3">
            <Link :href="route('listings.show', listing.slug)" class="relative flex h-12 w-12 flex-none items-center justify-center overflow-hidden rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink">
                <img
                    v-if="listing.cover_url"
                    :src="listing.cover_url"
                    :alt="listing.title"
                    class="h-full w-full object-cover"
                    @load="imageLoaded = true"
                />
                <component v-else :is="categoryIcon(listing.category_slug)" class="h-6 w-6" stroke-width="1.5" />
            </Link>
            <div class="min-w-0 flex-1">
                <Link :href="route('listings.show', listing.slug)" class="line-clamp-2 break-words font-display text-[18px] !font-extrabold leading-tight text-ivt-ink transition-colors hover:text-primary">{{ listing.title }}</Link>
                <p v-if="listing.provider?.company_name" class="mt-0.5 truncate text-[12px] text-ivt-ink-faint">{{ listing.provider.company_name }}</p>
            </div>
            <button
                type="button"
                class="flex h-11 w-11 flex-none items-center justify-center rounded-full text-primary transition-colors hover:bg-primary/10"
                aria-label="Elimină de la favorite"
                title="Elimină"
                @click="toggleFavorite"
            >
                <IconHeartFilled class="h-[18px] w-[18px]" />
            </button>
        </div>

        <ul class="mb-4 mt-4 flex flex-wrap gap-1.5">
            <li class="inline-flex max-w-full items-center rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-semibold text-ivt-ink">
                <span class="truncate">{{ listing.category }}</span>
            </li>
            <li class="inline-flex max-w-full items-center rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-semibold text-primary">
                <span class="truncate">{{ formatListingPrice(listing) }}</span>
            </li>
        </ul>

        <Link
            :href="route('listings.show', listing.slug)"
            class="pressable mt-auto flex h-12 items-center justify-center gap-2 rounded-[18px] bg-primary text-[14px] font-bold text-white transition-shadow hover:shadow-glow-primary"
        >
            Vezi anunțul <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
        </Link>
    </div>
</template>
