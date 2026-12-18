<script setup>
import PromotedBadge from '@/Components/PromotedBadge.vue';
import { Link } from '@inertiajs/vue3';
import {
    IconMapPin,
    IconPhone,
    IconEnvelope,
    IconChatText,
    IconHeart,
    IconSealCheck,
    IconHeartFilled,
    IconStarFilled,
} from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { useProviderFavoriteToggle } from '@/Composables/useProviderFavoriteToggle';

const props = defineProps({
    provider: { type: Object, required: true },
    favorited: { type: Boolean, default: false },
    showFavorite: { type: Boolean, default: true },
    // Phones: a tall card with a wide cover and large contact buttons.
    poster: { type: Boolean, default: false },
});

const emit = defineEmits(['favorite-toggled']);

const { isFavorited, toggle: toggleFavorite } = useProviderFavoriteToggle(
    props.provider.slug,
    props.favorited,
    (favorited) => emit('favorite-toggled', { id: props.provider.id, favorited }),
    props.provider.logo_url ?? props.provider.cover_url,
);

const location = (provider) => [provider.locality, provider.county].filter(Boolean).join(', ');
</script>

<template>
    <div class="ring-gradient group relative flex flex-col overflow-hidden rounded-[26px] bg-white shadow-ivt-soft ring-1 ring-ivt-line transition-all duration-300 hover:-translate-y-1.5 hover:shadow-ivt-deep">
        <Link :href="route('providers.show', provider.slug)" class="relative block aspect-[4/3] overflow-hidden bg-gradient-to-br from-ivt-paper-2 to-ivt-paper-3">
            <img
                v-if="provider.cover_url || provider.logo_url"
                :src="provider.cover_url || provider.logo_url"
                :alt="provider.company_name"
                class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                loading="lazy"
            />
            <div v-else class="flex h-full w-full items-center justify-center">
                <component :is="categoryIcon(provider.category_slug)" class="h-14 w-14 text-ivt-ink/15" stroke-width="1.25" />
            </div>
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-ivt-ink/55 via-ivt-ink/10 to-transparent" />

            <span v-if="provider.category" class="absolute bottom-2 left-2 max-w-[55%] truncate rounded-full bg-white/80 px-2.5 py-1 text-[10.5px] font-bold sm:bottom-3 sm:left-3 sm:max-w-[60%] sm:px-3 sm:text-[11.5px] text-ivt-ink backdrop-blur-md">{{ provider.category }}</span>
            <div class="absolute left-2 top-2 flex items-center gap-1.5 sm:left-3 sm:top-3">
                <span v-if="provider.is_featured" class="rounded-full border border-white/20 bg-brand px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.08em] text-white shadow-glow-primary">Premium</span>
                <PromotedBadge v-if="provider.is_promoted" />
            </div>
            <span v-if="provider.rating" class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-white/90 px-2 py-1 text-[12px] backdrop-blur-md sm:bottom-3 sm:right-3 sm:px-2.5 sm:text-[12.5px] font-bold text-ivt-ink shadow-sm">
                <IconStarFilled class="h-3.5 w-3.5 text-ivt-accent-bright" /> {{ provider.rating }}
                <span class="hidden font-medium text-ivt-ink-faint sm:inline">({{ provider.reviews_count }})</span>
            </span>
        </Link>

        <button
            v-if="showFavorite"
            type="button"
            @click="toggleFavorite"
            class="absolute right-2 top-2 flex h-9 w-9 items-center sm:right-3 sm:top-3 sm:h-10 sm:w-10 justify-center rounded-full bg-white/85 text-primary shadow-sm backdrop-blur-md transition-transform duration-150 hover:scale-110 active:scale-95"
            :aria-label="isFavorited ? 'Elimină de la favorite' : 'Adaugă la favorite'"
        >
            <IconHeartFilled v-if="isFavorited" class="h-[18px] w-[18px] text-primary" />
            <IconHeart v-else class="h-[18px] w-[18px]" />
        </button>

        <div class="flex min-w-0 flex-1 flex-col p-3.5 sm:p-4">
            <Link :href="route('providers.show', provider.slug)" class="flex items-center gap-1.5 font-display text-[15px] !font-extrabold leading-snug text-ivt-ink sm:text-[16px]">
                <span class="truncate">{{ provider.company_name }}</span>
                <IconSealCheck v-if="provider.is_verified" class="h-4 w-4 flex-none text-ivt-teal sm:h-[18px] sm:w-[18px]" title="Verificat ANAF" />
            </Link>
            <p v-if="location(provider)" class="mt-0.5 flex items-center gap-1 text-[12px] text-ivt-ink-faint sm:mt-0.5 sm:text-[12.5px]">
                <IconMapPin class="h-3.5 w-3.5 flex-none" /> <span class="truncate">{{ location(provider) }}</span>
            </p>

            <div class="mt-auto flex flex-col gap-2.5 pt-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:pt-3">
                <span class="self-start truncate rounded-full bg-primary/10 px-3 py-1.5 text-[12px] font-bold text-primary sm:px-3 sm:py-1.5 sm:text-[12.5px]">{{ formatListingPrice(provider) }}</span>
                <div class="flex gap-1.5 sm:gap-2">
                    <a
                        v-if="provider.phone"
                        :href="`tel:${provider.phone}`"
                        title="Sună"
                        aria-label="Sună"
                        class="flex h-10 flex-1 items-center justify-center rounded-full bg-ivt-paper-2 sm:h-9 sm:w-9 sm:flex-none text-ivt-ink transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand hover:text-white hover:shadow-glow-primary"
                    >
                        <IconPhone class="h-[18px] w-[18px]" />
                    </a>
                    <a
                        v-if="provider.whatsapp"
                        :href="`https://wa.me/${provider.whatsapp.replace(/[^0-9]/g, '')}`"
                        target="_blank"
                        rel="noopener"
                        title="WhatsApp"
                        aria-label="WhatsApp"
                        class="flex h-10 flex-1 items-center justify-center rounded-full bg-ivt-paper-2 sm:h-9 sm:w-9 sm:flex-none text-ivt-ink transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand hover:text-white hover:shadow-glow-primary"
                    >
                        <IconChatText class="h-[18px] w-[18px]" />
                    </a>
                    <a
                        v-if="provider.email"
                        :href="`mailto:${provider.email}`"
                        title="Email"
                        aria-label="Email"
                        class="flex h-10 flex-1 items-center justify-center rounded-full bg-ivt-paper-2 sm:h-9 sm:w-9 sm:flex-none text-ivt-ink transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand hover:text-white hover:shadow-glow-primary"
                    >
                        <IconEnvelope class="h-[18px] w-[18px]" />
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
