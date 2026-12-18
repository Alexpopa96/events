<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import Button from '@/Components/Provider/Ui/Button.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import { offerStatusMeta } from '@/Composables/useOfferStatus';
import { IconCalendarBlank, IconCheckCircle, IconClock, IconCurrency, IconDownloadSimple, IconEnvelope, IconMapPin, IconPhone, IconSparkle } from '@/icons';

const props = defineProps({
    offers: Array,
    filter: String,
    counts: Object,
    totals: Object,
});

const tabs = [
    { key: 'all', label: 'Toate' },
    { key: 'awaiting', label: 'În așteptare' },
    { key: 'accepted', label: 'Acceptate' },
    { key: 'declined', label: 'Închise' },
];

const setFilter = (filter) => router.get(route('provider.offers.index'), { filter }, { preserveScroll: true, replace: true });

const lei = (value) => `${value.toLocaleString('ro-RO')} lei`;

const summary = computed(() => [
    { label: 'În așteptare', value: lei(props.totals.awaiting), hint: `${props.counts.awaiting} ${props.counts.awaiting === 1 ? 'ofertă' : 'oferte'}`, icon: IconClock },
    { label: 'Câștigat', value: lei(props.totals.accepted), hint: `${props.counts.accepted} acceptate`, icon: IconCheckCircle },
    { label: 'Rată de acceptare', value: props.totals.rate === null ? '—' : `${props.totals.rate}%`, hint: 'din ofertele cu rezultat', icon: IconSparkle },
]);

const isAwaiting = (offer) => ['sent', 'viewed'].includes(offer.status);

const validity = (offer) => {
    if (!isAwaiting(offer)) return `valabilă până la ${offer.valid_until}`;
    if (offer.days_left === 0) return 'expiră azi';
    if (offer.days_left === 1) return 'expiră mâine';
    return `expiră în ${offer.days_left} zile`;
};

const initials = (name) => (name || '?').split(' ').map((part) => part[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <ProviderLayout title="Ofertele mele">
        <div class="space-y-5">
            <!-- Totals -->
            <div v-if="counts.all" class="overflow-hidden rounded-3xl bg-brand p-4 text-white shadow-lg shadow-primary/20 sm:p-6">
                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div v-for="(item, index) in summary" :key="item.label" class="min-w-0 rounded-2xl bg-white/15 p-4 backdrop-blur" :class="index === 2 && 'col-span-2 sm:col-span-1'">
                        <dt class="flex items-center gap-1.5 text-xs font-semibold text-white/75">
                            <component :is="item.icon" class="h-4 w-4 flex-none" /> {{ item.label }}
                        </dt>
                        <dd class="mt-1.5 truncate font-display text-2xl tabular-nums sm:text-3xl">{{ item.value }}</dd>
                        <dd class="text-xs text-white/70">{{ item.hint }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Filters -->
            <div class="flex gap-1 overflow-x-auto rounded-full bg-ivt-paper-2 p-1 sm:inline-flex" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="filter === tab.key"
                    class="flex flex-none items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition-all duration-150"
                    :class="filter === tab.key ? 'bg-white text-primary shadow-sm shadow-ivt-ink/10' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                    @click="setFilter(tab.key)"
                >
                    {{ tab.label }} <span class="tabular-nums opacity-60">{{ counts[tab.key] }}</span>
                </button>
            </div>

            <EmptyState
                v-if="!offers.length"
                :icon="IconCurrency"
                title="Nicio ofertă aici"
                description="Trimite oferte din cererile clienților, la cea care te interesează."
            >
                <Button :href="route('provider.leads.index')">Vezi cererile clienților</Button>
            </EmptyState>

            <ul v-else class="grid gap-4 lg:grid-cols-2">
                <Card v-for="offer in offers" :key="offer.id" as="li" class="flex flex-col p-5 transition-all duration-200 hover:border-primary/30 hover:shadow-lg">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">{{ initials(offer.lead.name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-semibold text-ivt-ink">{{ offer.lead.name }}</p>
                            <p class="truncate text-xs text-ivt-ink-soft">{{ offer.lead.title || offer.lead.category }} · {{ offer.created_at }}</p>
                        </div>
                        <span class="inline-flex flex-none items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold" :class="offerStatusMeta[offer.status].class">
                            <component :is="offerStatusMeta[offer.status].icon" class="h-3.5 w-3.5" /> {{ offerStatusMeta[offer.status].label }}
                        </span>
                    </div>

                    <div class="mt-4 rounded-2xl bg-ivt-paper-2/70 px-4 py-3">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                            <span class="font-display text-3xl tabular-nums text-ivt-ink">{{ lei(offer.price) }}</span>
                            <span class="text-xs font-semibold" :class="isAwaiting(offer) && offer.days_left <= 3 ? 'text-warning-700' : 'text-ivt-ink-soft'">{{ validity(offer) }}</span>
                        </div>
                        <p v-if="offer.previous_price && offer.previous_price !== offer.price" class="text-xs" :class="offer.price < offer.previous_price ? 'text-success-700' : 'text-warning-700'">
                            {{ offer.price < offer.previous_price ? '↓' : '↑' }} de la {{ lei(offer.previous_price) }} · versiunea {{ offer.version }}
                        </p>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ivt-ink-soft">
                        <span v-if="offer.lead.event_date" class="inline-flex items-center gap-1"><IconCalendarBlank class="h-3.5 w-3.5 text-primary" /> {{ offer.lead.event_date }}</span>
                        <span v-if="offer.lead.city" class="inline-flex items-center gap-1"><IconMapPin class="h-3.5 w-3.5 text-primary" /> {{ offer.lead.city }}</span>
                        <span v-if="offer.listing" class="min-w-0 truncate">{{ offer.listing.title }}</span>
                    </div>

                    <ul v-if="offer.includes.length" class="mt-3 flex flex-wrap gap-1.5">
                        <li v-for="line in offer.includes" :key="line" class="rounded-full border border-ivt-line px-2.5 py-1 text-xs text-ivt-ink-soft">{{ line }}</li>
                    </ul>

                    <p v-if="offer.decline_reason" class="mt-3 rounded-xl bg-danger-50 px-3.5 py-2.5 text-sm text-danger-700">Motiv refuz: {{ offer.decline_reason }}</p>

                    <div v-if="offer.client" class="mt-3 flex flex-wrap gap-2 rounded-2xl bg-success-50 p-3">
                        <a v-if="offer.client.phone" :href="`tel:${offer.client.phone}`" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-2 text-sm font-semibold text-success-700">
                            <IconPhone class="h-4 w-4" /> {{ offer.client.phone }}
                        </a>
                        <a :href="`mailto:${offer.client.email}`" class="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-white px-3.5 py-2 text-sm font-semibold text-success-700">
                            <IconEnvelope class="h-4 w-4 flex-none" /> <span class="truncate">{{ offer.client.email }}</span>
                        </a>
                    </div>

                    <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                        <Link :href="route('provider.leads.offer.create', offer.lead.id)" class="inline-flex items-center justify-center rounded-full bg-primary/10 px-4 py-2 text-xs font-semibold text-primary transition-colors duration-150 hover:bg-primary hover:text-white">
                            {{ isAwaiting(offer) ? 'Modifică propunerea' : 'Deschide propunerea' }}
                        </Link>
                        <a :href="route('offers.pdf', offer.id)" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ivt-ink-soft hover:text-primary">
                            <IconDownloadSimple class="h-4 w-4" /> PDF
                        </a>
                    </div>
                </Card>
            </ul>
        </div>
    </ProviderLayout>
</template>
