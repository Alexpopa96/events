<script setup>
import { computed, ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import ListingRow from '@/Components/Provider/ListingRow.vue';
import TrendChart from '@/Components/Provider/TrendChart.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import {
    IconPlus,
    IconSquaresFour,
    IconChartBar,
    IconCaretDown,
    IconPencilSimple,
    IconClock,
    IconCheckCircle,
    IconXCircle,
    IconArchive,
    IconMagnifyingGlass,
    IconEye,
    IconPhone,
    IconChatCircle,
    IconImage,
} from '@/icons';


const props = defineProps({
    listings: Array,
    quota: Object,
    trend: Array,
    performance: Array,
});

const perfById = computed(() => Object.fromEntries(props.performance.map((row) => [row.id, row])));

const filters = [
    { value: 'all', label: 'Toate', icon: IconSquaresFour },
    { value: 'draft', label: 'Ciornă', icon: IconPencilSimple },
    { value: 'pending_review', label: 'În verificare', icon: IconClock },
    { value: 'published', label: 'Publicate', icon: IconCheckCircle },
    { value: 'rejected', label: 'Respinse', icon: IconXCircle },
    { value: 'archived', label: 'Arhivate', icon: IconArchive },
];

const activeFilter = ref('all');
const search = ref('');
const showPerformance = ref(true);

const counts = computed(() => {
    const map = { all: props.listings.length };
    for (const listing of props.listings) {
        map[listing.status] = (map[listing.status] ?? 0) + 1;
    }
    return map;
});

const filteredListings = computed(() => {
    const term = search.value.trim().toLocaleLowerCase('ro-RO');

    return props.listings.filter((listing) =>
        (activeFilter.value === 'all' || listing.status === activeFilter.value)
        && (!term || listing.title.toLocaleLowerCase('ro-RO').includes(term)));
});

const quotaReached = computed(() => props.quota.max !== null && props.quota.used >= props.quota.max);
const quotaShare = computed(() => {
    if (props.quota.max === null) return 100;

    return props.quota.max ? Math.min(100, Math.round((props.quota.used / props.quota.max) * 100)) : 100;
});

// All-time totals over every listing.
const sum = (key) => props.performance.reduce((total, row) => total + row[key], 0);
const totals = computed(() => [
    { label: 'Vizualizări', value: sum('views_count'), icon: IconEye },
    { label: 'Click-uri telefon', value: sum('phone_clicks'), icon: IconPhone },
    { label: 'Click-uri WhatsApp', value: sum('whatsapp_clicks'), icon: IconChatCircle },
]);

// `performance` arrives ordered by views, most seen first.
const mostViews = computed(() => Math.max(1, ...props.performance.map((row) => row.views_count)));
const showAll = ref(false);
const ranking = computed(() => (showAll.value ? props.performance : props.performance.slice(0, 5)));
const coverById = computed(() => Object.fromEntries(props.listings.map((listing) => [listing.id, listing.cover_url])));

const tones = {
    all: 'bg-ivt-violet-soft text-ivt-violet',
    draft: 'bg-ivt-paper-2 text-ivt-ink-soft',
    pending_review: 'bg-warning-50 text-warning-600',
    published: 'bg-success-50 text-success-600',
    rejected: 'bg-danger-50 text-danger-600',
    archived: 'bg-ivt-paper-2 text-ivt-ink-soft',
};

const listingToDelete = ref(null);
const deleting = ref(false);

const destroy = (listing) => {
    listingToDelete.value = listing;
};

const confirmDestroy = () => {
    deleting.value = true;
    router.delete(route('provider.listings.destroy', listingToDelete.value.id), {
        onFinish: () => {
            deleting.value = false;
            listingToDelete.value = null;
        },
    });
};
</script>

<template>
    <ProviderLayout title="Anunțurile mele">
        <div class="space-y-6">
        <!-- Hero -->
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-6 text-ivt-on-dark sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-violet/30 blur-3xl"></div>
            <div class="relative">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="font-display text-2xl font-semibold tracking-tight text-white sm:text-3xl">Anunțurile tale</h2>
                        <p class="mt-1 text-sm text-ivt-on-dark-dim">Administrează-le și vezi cum performează.</p>
                    </div>
                    <Link :href="route('provider.listings.create')" class="inline-flex flex-none items-center justify-center gap-1.5 rounded-full bg-primary px-6 py-3 text-sm font-semibold text-white shadow-glow-primary transition-colors hover:bg-primary-bright">
                        <IconPlus class="h-4 w-4" /> Anunț nou
                    </Link>
                </div>

                <dl class="mt-6 grid grid-cols-3 gap-3">
                    <div v-for="total in totals" :key="total.label" class="min-w-0 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur">
                        <dt class="flex items-center gap-1.5 text-xs text-ivt-on-dark-dim">
                            <component :is="total.icon" class="h-3.5 w-3.5 flex-none" /> <span class="truncate">{{ total.label }}</span>
                        </dt>
                        <dd class="mt-1 font-display text-2xl font-semibold tabular-nums text-white">{{ total.value.toLocaleString('ro-RO') }}</dd>
                    </div>
                </dl>

                <div v-if="quota.max !== null" class="mt-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-ivt-on-dark-dim">
                            <span class="font-semibold tabular-nums text-white">{{ quota.used }} / {{ quota.max }}</span> anunțuri din planul {{ quota.plan_name }}
                        </span>
                        <Link v-if="quotaReached" :href="route('provider.subscription.index')" class="font-semibold text-white underline">Mărește planul</Link>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10">
                        <div class="h-full rounded-full transition-all duration-500" :class="quotaReached ? 'bg-warning-400' : 'bg-primary-bright'" :style="{ width: quotaShare + '%' }"></div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Performance -->
        <section v-if="listings.length" class="overflow-hidden rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft">
            <button type="button" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left sm:px-7" :aria-expanded="showPerformance" @click="showPerformance = !showPerformance">
                <span class="flex items-center gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconChartBar class="h-5 w-5" /></span>
                    <span>
                        <span class="block font-display text-lg text-ivt-ink">Analiză performanță</span>
                        <span class="block text-xs text-ivt-ink-faint">Evoluția în timp și anunțurile cele mai văzute</span>
                    </span>
                </span>
                <IconCaretDown class="h-5 w-5 flex-none text-ivt-ink-soft transition-transform duration-200" :class="showPerformance && 'rotate-180'" />
            </button>

            <div v-if="showPerformance" class="grid gap-8 border-t border-ivt-line p-5 sm:p-7 2xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <div class="min-w-0">
                    <TrendChart :data="trend" />
                </div>

                <div class="min-w-0">
                    <h4 class="text-sm font-semibold text-ivt-ink">Cele mai văzute anunțuri</h4>
                    <p class="text-xs text-ivt-ink-faint">Totaluri de la publicare.</p>

                    <ol class="mt-4 space-y-2">
                        <li v-for="(row, index) in ranking" :key="row.id">
                            <Link :href="route('provider.listings.edit', row.id)" class="flex items-center gap-3 rounded-2xl p-2 transition-colors hover:bg-ivt-paper-2/60">
                                <span class="w-4 flex-none text-center text-xs font-bold tabular-nums text-ivt-ink-faint">{{ index + 1 }}</span>
                                <span class="flex h-10 w-12 flex-none items-center justify-center overflow-hidden rounded-lg bg-ivt-paper-2">
                                    <img v-if="coverById[row.id]" :src="coverById[row.id]" alt="" loading="lazy" class="h-full w-full object-cover" />
                                    <IconImage v-else class="h-4 w-4 text-ivt-ink-faint" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-semibold text-ivt-ink">{{ row.title }}</span>
                                        <span class="flex-none text-sm font-bold tabular-nums text-ivt-ink">{{ row.views_count.toLocaleString('ro-RO') }}</span>
                                    </span>
                                    <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-ivt-paper-2">
                                        <span class="block h-full rounded-full bg-primary" :style="{ width: (row.views_count / mostViews) * 100 + '%' }"></span>
                                    </span>
                                    <span class="mt-1 block truncate text-xs tabular-nums text-ivt-ink-soft">
                                        {{ row.phone_clicks }} tel. · {{ row.whatsapp_clicks }} WhatsApp · {{ row.conversion_rate }}% conversie
                                    </span>
                                </span>
                            </Link>
                        </li>
                    </ol>
                    <button v-if="performance.length > 5" type="button" class="mt-3 text-xs font-semibold text-primary hover:text-primary-bright" @click="showAll = !showAll">
                        {{ showAll ? 'Arată mai puține' : `Arată toate (${performance.length})` }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Status cards double as filters -->
        <div v-if="listings.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-6">
            <button
                v-for="filter in filters"
                :key="filter.value"
                type="button"
                :aria-pressed="activeFilter === filter.value"
                class="flex min-w-0 items-center gap-3 rounded-2xl border bg-white p-3 text-left transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20"
                :class="activeFilter === filter.value ? 'border-primary ring-4 ring-primary/10' : 'border-ivt-line hover:border-primary/30'"
                @click="activeFilter = filter.value"
            >
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl" :class="tones[filter.value]">
                    <component :is="filter.icon" class="h-5 w-5" />
                </span>
                <span class="min-w-0">
                    <span class="block text-xl font-bold leading-none tabular-nums text-ivt-ink">{{ counts[filter.value] ?? 0 }}</span>
                    <span class="mt-1 block truncate text-xs font-medium text-ivt-ink-soft">{{ filter.label }}</span>
                </span>
            </button>
        </div>

        <div v-if="listings.length" class="relative w-full sm:max-w-sm">
            <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
            <input
                v-model="search"
                type="search"
                placeholder="Caută după titlu..."
                aria-label="Caută anunțuri"
                class="w-full rounded-full border-ivt-line bg-white py-2.5 pl-10 pr-4 text-sm text-ivt-ink placeholder:text-ivt-ink-faint focus:border-primary focus:ring-4 focus:ring-primary/10"
            />
        </div>

        <div v-if="!listings.length" class="bg-white border border-ivt-line rounded-2xl py-16 px-6 text-center shadow-sm shadow-ivt-ink/5">
            <div class="w-14 h-14 rounded-full bg-ivt-paper-2 flex items-center justify-center mx-auto mb-4">
                <IconSquaresFour class="w-7 h-7 text-primary" />
            </div>
            <p class="text-sm font-medium text-ivt-ink mb-1">Nu ai încă nicio postare.</p>
            <p class="text-sm text-ivt-ink-soft mb-5">Creează primul tău anunț ca să apari în fața clienților.</p>
            <Link
                :href="route('provider.listings.create')"
                class="inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-primary/25 transition-all duration-200 hover:brightness-110 hover:shadow-glow-blue hover:shadow-md hover:shadow-primary/30"
            >
                <IconPlus class="w-4 h-4" /> Creează primul tău anunț
            </Link>
        </div>

        <div v-else-if="!filteredListings.length" class="bg-white border border-ivt-line rounded-2xl py-14 text-center shadow-sm shadow-ivt-ink/5">
            <p class="text-sm text-ivt-ink-soft">{{ search.trim() ? 'Niciun anunț nu se potrivește căutării.' : 'Niciun anunț în această categorie.' }}</p>
        </div>

        <ul v-else class="divide-y divide-ivt-line rounded-2xl border border-ivt-line bg-white shadow-ivt-soft">
            <ListingRow
                v-for="listing in filteredListings"
                :key="listing.id"
                :listing="listing"
                :stats="perfById[listing.id]"
                @delete="destroy"
            />
        </ul>

        </div>

        <ConfirmDialog
            :show="!!listingToDelete"
            @update:show="(v) => !v && (listingToDelete = null)"
            title="Ștergi acest anunț?"
            :message="listingToDelete ? `Ștergi anunțul „${listingToDelete.title}”? Nu poate fi anulat.` : ''"
            confirm-label="Șterge"
            :processing="deleting"
            @confirm="confirmDestroy"
        />
    </ProviderLayout>
</template>
