<script setup>
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconArrowsDownUp, IconBell, IconCheck, IconMapPin, IconStarFilled, IconX } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';

/* The first listings of the county picked on the map, so a client can look
   around without leaving it. `preview` is null until the first answer lands. */
const props = defineProps({
    county: { type: Object, required: true },
    preview: { type: Object, default: null },
    loading: { type: Boolean, default: false },
    // Where "see all" goes: the listings page filtered to this county.
    href: { type: String, required: true },
    // 'listings' or 'providers': what the rows are and where they lead.
    kind: { type: String, default: 'listings' },
    // Email alert for new listings here: offered to clients who can save searches, a login hint to guests.
    canAlert: { type: Boolean, default: false },
    hasAlert: { type: Boolean, default: false },
    guest: { type: Boolean, default: false },
    alerting: { type: Boolean, default: false },
});

defineEmits(['close', 'alert', 'compare']);

const providers = props.kind === 'providers';
const noun = providers ? { one: 'furnizor', many: 'furnizori', all: 'toți furnizorii', page: 'furnizorii' } : { one: 'anunț', many: 'anunțuri', all: 'toate anunțurile', page: 'anunțurile' };
const label = (count) => (count === 1 ? `1 ${noun.one}` : `${count} ${noun.many}`);
const townHref = (town) => route(providers ? 'providers.index' : 'listings.index', { county_ids: [props.county.id], q: town.name });
const showRoute = (item) => (providers ? route('providers.show', item.slug) : route('listings.show', item.slug));
</script>

<template>
    <div aria-live="polite">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink">
                <IconMapPin class="h-5 w-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-[19px] !font-extrabold leading-tight text-ivt-ink">{{ county.name }}</p>
                <p class="text-[13px] text-ivt-ink-soft">
                    <template v-if="preview">{{ preview.total ? label(preview.total) : `Niciun ${noun.one} încă` }}</template>
                    <template v-else>Se încarcă…</template>
                </p>
            </div>
            <button type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft transition-colors hover:text-ivt-ink" aria-label="Închide previzualizarea" @click="$emit('close')">
                <IconX class="h-4 w-4" />
            </button>
        </div>

        <div v-if="preview?.localities?.length" class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">Localități</p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <Link v-for="town in preview.localities" :key="town.name" :href="townHref(town)" class="pressable inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-semibold text-ivt-ink ring-1 ring-ivt-line transition-colors hover:ring-ivt-ink/25">
                    {{ town.name }} <span class="tabular-nums text-ivt-ink-faint">{{ town.count }}</span>
                </Link>
            </div>
        </div>

        <div class="mt-4 transition-opacity duration-200" :class="loading && preview && 'opacity-50'">
            <!-- First load -->
            <ul v-if="!preview" class="space-y-2" aria-hidden="true">
                <li v-for="n in 3" :key="n" class="flex animate-pulse items-center gap-3 rounded-2xl bg-ivt-paper-2 p-2.5">
                    <span class="h-16 w-16 flex-none rounded-xl bg-ivt-paper-3" />
                    <span class="flex-1 space-y-2">
                        <span class="block h-3 w-3/4 rounded bg-ivt-paper-3" />
                        <span class="block h-3 w-1/2 rounded bg-ivt-paper-3" />
                    </span>
                </li>
            </ul>

            <ul v-else-if="preview.listings.length" class="space-y-2">
                <li v-for="listing in preview.listings" :key="listing.id">
                    <Link :href="showRoute(listing)" class="group flex items-center gap-3 rounded-2xl p-2.5 ring-1 ring-ivt-line transition-all hover:-translate-y-0.5 hover:bg-ivt-paper-2/60 hover:ring-ivt-ink/20">
                        <span class="flex h-16 w-16 flex-none items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-ivt-paper-2 to-ivt-paper-3">
                            <img v-if="listing.cover_url" :src="listing.cover_url" :alt="listing.title" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110" loading="lazy" />
                            <component :is="categoryIcon(listing.category_slug)" v-else class="h-7 w-7 text-ivt-ink/20" stroke-width="1.25" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-bold text-ivt-ink">{{ listing.title }}</span>
                            <span class="mt-0.5 block truncate text-[12px] text-ivt-ink-faint">{{ listing.category }} · {{ listing.provider }}</span>
                            <span class="mt-1 flex items-center justify-between gap-2">
                                <span class="truncate text-[12.5px] font-semibold text-ivt-ink">{{ formatListingPrice(listing) }}</span>
                                <span v-if="listing.rating" class="inline-flex flex-none items-center gap-1 text-[12px] font-bold text-ivt-ink">
                                    <IconStarFilled class="h-3.5 w-3.5 text-ivt-accent-bright" /> {{ listing.rating }}
                                </span>
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>

            <p v-else class="rounded-2xl border border-dashed border-ivt-line bg-ivt-paper-2/50 px-4 py-6 text-center text-[13.5px] text-ivt-ink-soft">
                Nu sunt {{ noun.many }} aici pentru filtrele alese.
            </p>
        </div>

        <div v-if="preview" class="mt-3 space-y-2">
            <button type="button" class="pressable flex w-full items-center justify-center gap-2 rounded-2xl border border-ivt-line bg-white px-4 py-3 text-[13.5px] font-bold text-ivt-ink transition-colors hover:border-ivt-ink/30" @click="$emit('compare')">
                <IconArrowsDownUp class="h-4 w-4 rotate-90" /> Compară cu alt județ
            </button>
            <Link v-if="hasAlert" :href="route('saved-searches.index')" class="flex items-center gap-2.5 rounded-2xl bg-success-50 px-4 py-3 text-[13px] font-semibold text-success-700 ring-1 ring-success-200">
                <IconCheck class="h-4 w-4 flex-none" stroke-width="2.5" />
                <span class="min-w-0 flex-1">Te anunțăm pe email când apar anunțuri în {{ county.name }}</span>
                <span class="flex-none underline underline-offset-2">Gestionează</span>
            </Link>
            <button v-else-if="canAlert" type="button" :disabled="alerting" class="pressable flex w-full items-center justify-center gap-2 rounded-2xl border border-ivt-line bg-white px-4 py-3 text-[13.5px] font-bold text-ivt-ink transition-colors hover:border-ivt-ink/30 disabled:opacity-60" @click="$emit('alert')">
                <IconBell class="h-4 w-4" /> Anunță-mă când apar anunțuri aici
            </button>
            <Link v-else-if="guest" :href="route('login')" class="flex items-center justify-center gap-2 rounded-2xl bg-ivt-paper-2 px-4 py-3 text-[13px] font-semibold text-ivt-ink-soft transition-colors hover:text-ivt-ink">
                <IconBell class="h-4 w-4" /> Autentifică-te ca să primești alerte pe email
            </Link>
        </div>

        <Link v-if="preview?.total" :href="href" class="pressable mt-3 flex h-12 items-center justify-center gap-2 rounded-[18px] bg-primary text-[14px] font-bold text-white transition-shadow hover:shadow-glow-primary">
            {{ preview.total > preview.listings.length ? `Vezi toți cei ${preview.total} ${noun.many}` : `Vezi ${noun.page}` }}
            <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
        </Link>
    </div>
</template>
