<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { IconFileText, IconMagnifyingGlass, IconMoney, IconSealCheck } from '@/icons';
import debounce from 'lodash/debounce';
import Layout from '@/Layouts/Layout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';

const props = defineProps({
    invoices: Object,
    filters: Object,
    counts: Object,
    stats: Object,
});

const page = usePage();
const search = ref(props.filters.search ?? '');

const tabs = [
    { key: 'all', label: 'Toate' },
    { key: 'paid', label: 'Plătite' },
    { key: 'pending', label: 'În așteptare' },
    { key: 'failed', label: 'Eșuate' },
    { key: 'refunded', label: 'Rambursate' },
];

const money = (value) => value.toLocaleString('ro-RO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const cards = computed(() => [
    { label: 'Total încasat', value: `${money(props.stats.total)} lei`, hint: 'din facturile plătite', icon: IconMoney, tone: 'bg-primary/10 text-primary' },
    { label: 'Încasat luna aceasta', value: `${money(props.stats.month)} lei`, hint: 'după data plății', icon: IconSealCheck, tone: 'bg-success-50 text-success-600' },
    { label: 'Facturi plătite', value: props.stats.paid, hint: 'în total', icon: IconFileText, tone: 'bg-ivt-paper-2 text-ivt-ink-soft' },
]);

const applyFilters = (overrides = {}) => {
    router.get(
        route('administration.invoices.index'),
        { status: props.filters.status, search: search.value, ...overrides },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

watch(search, debounce(() => applyFilters(), 350));

const isFiltered = computed(() => props.filters.status !== 'all' || props.filters.search);

const clearFilters = () => {
    search.value = '';
    applyFilters({ status: 'all', search: '' });
};

const columns = 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)_minmax(0,1fr)_8rem_8rem_4.5rem]';
</script>

<template>
    <Head title="Facturi" />
    <Layout title="Facturi" :breadcrumbs="['Administrare', 'Facturi']">
        <div class="space-y-6">
            <p class="text-sm text-ivt-ink-soft">Facturile emise furnizorilor pentru plata abonamentelor.</p>

            <div class="grid gap-4 sm:grid-cols-3">
                <div v-for="card in cards" :key="card.label" class="rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft">
                    <span class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-ivt-ink-soft">{{ card.label }}</span>
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-2xl" :class="card.tone">
                            <component :is="card.icon" class="h-5 w-5" />
                        </span>
                    </span>
                    <span class="mt-2 block font-display text-3xl font-semibold tabular-nums text-ivt-ink">{{ card.value }}</span>
                    <span class="mt-1 block text-xs text-ivt-ink-faint">{{ card.hint }}</span>
                </div>
            </div>

            <div class="rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft">
                <div class="space-y-4 border-b border-ivt-line p-4 sm:p-5">
                    <div class="flex gap-1 overflow-x-auto" role="group" aria-label="Status">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            :aria-pressed="filters.status === tab.key"
                            class="inline-flex flex-none items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                            :class="filters.status === tab.key ? 'bg-ivt-ink text-white' : 'text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink'"
                            @click="applyFilters({ status: tab.key })"
                        >
                            {{ tab.label }}
                            <span class="rounded-full px-1.5 text-xs tabular-nums" :class="filters.status === tab.key ? 'bg-white/20' : 'bg-ivt-paper-2 text-ivt-ink-faint'">{{ counts[tab.key] ?? 0 }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-3 md:flex-row md:items-center">
                        <div class="relative w-full md:max-w-sm">
                            <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                            <input v-model="search" type="search" placeholder="Caută număr, firmă sau CUI..." aria-label="Caută facturi" class="w-full rounded-full border-ivt-line bg-ivt-paper-2/50 py-2.5 pl-10 pr-4 text-sm text-ivt-ink focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/10" />
                        </div>
                        <button v-if="isFiltered" type="button" class="text-sm font-semibold text-primary hover:text-primary-bright md:ml-auto" @click="clearFilters">
                            Șterge filtrele
                        </button>
                    </div>
                </div>

                <div v-if="invoices.data.length === 0" class="flex flex-col items-center px-4 py-16 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ivt-paper-2 text-ivt-ink-faint">
                        <IconFileText class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-ivt-ink">Nicio factură găsită</p>
                    <p class="mt-1 text-xs text-ivt-ink-faint">{{ isFiltered ? 'Încearcă alte filtre.' : 'Facturile apar aici după plata unui abonament.' }}</p>
                </div>

                <template v-else>
                    <div class="hidden gap-4 px-5 py-3 text-xs font-semibold uppercase tracking-wide text-ivt-ink-faint lg:grid" :class="columns">
                        <span>Factură</span><span>Furnizor</span><span>Plan</span><span>Sumă</span><span>Status</span><span></span>
                    </div>
                    <ul class="divide-y divide-ivt-line border-ivt-line lg:border-t">
                        <li v-for="invoice in invoices.data" :key="invoice.id" class="grid items-center gap-2 px-4 py-4 transition-colors hover:bg-ivt-paper-2/40 sm:px-5 lg:gap-4" :class="columns">
                            <div>
                                <p class="text-sm font-semibold tabular-nums text-ivt-ink">{{ invoice.number }}</p>
                                <p class="text-xs tabular-nums text-ivt-ink-faint">{{ invoice.issued_at ?? '—' }}</p>
                            </div>
                            <div class="min-w-0">
                                <component
                                    :is="page.props.auth.can.moderateProviders && invoice.provider.id ? Link : 'span'"
                                    :href="page.props.auth.can.moderateProviders && invoice.provider.id ? route('administration.providers.show', invoice.provider.id) : undefined"
                                    class="block truncate text-sm font-semibold text-ivt-ink hover:text-primary"
                                >
                                    {{ invoice.provider.company_name }}
                                </component>
                                <p class="text-xs tabular-nums text-ivt-ink-faint">{{ invoice.provider.id ? `CUI ${invoice.provider.cui ?? '—'}` : 'Client' }}</p>
                            </div>
                            <p class="text-sm text-ivt-ink-soft">{{ invoice.plan_name ?? '—' }}</p>
                            <p class="text-sm font-semibold tabular-nums text-ivt-ink">{{ money(invoice.amount) }} {{ invoice.currency }}</p>
                            <div><StatusBadge :status="invoice.status" /></div>
                            <a :href="route('administration.invoices.show', invoice.id)" target="_blank" rel="noopener" class="text-sm font-semibold text-primary hover:text-primary-bright" :aria-label="`Vezi factura ${invoice.number}`">
                                Vezi
                            </a>
                        </li>
                    </ul>
                </template>
            </div>

            <Pagination v-if="invoices.total > invoices.per_page" :name="invoices" :links="invoices.links" />
        </div>
    </Layout>
</template>
