<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import {
    IconMagnifyingGlass,
    IconX,
    IconCaretRight,
    IconMapPin,
    IconChatText,
    IconStack,
    IconClock,
    IconCheckCircle,
    IconXCircle,
    IconLock,
    IconCalendarBlank,
    IconMagnifyingGlassMinus,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';

const props = defineProps({
    quoteRequests: Object,
    filters: Object,
    counts: Object,
});

const search = ref(props.filters.search ?? '');
const loading = ref(false);

const tabs = [
    { key: 'all', label: 'Toate', icon: IconStack, tone: 'bg-ivt-blue-soft text-ivt-blue' },
    { key: 'pending_review', label: 'În așteptare', icon: IconClock, tone: 'bg-warning-50 text-warning-600' },
    { key: 'open', label: 'Aprobate', icon: IconCheckCircle, tone: 'bg-success-50 text-success-600' },
    { key: 'rejected', label: 'Respinse', icon: IconXCircle, tone: 'bg-danger-50 text-danger-600' },
    { key: 'closed', label: 'Închise', icon: IconLock, tone: 'bg-ivt-paper-2 text-ivt-ink-soft' },
];

const share = (key) => (props.counts.all ? Math.round(((props.counts[key] ?? 0) / props.counts.all) * 100) : 0);

const isFiltered = computed(() => props.filters.status !== 'all' || !!props.filters.search);

const applyFilters = (overrides = {}) => {
    router.get(
        route('administration.quote-requests.index'),
        { status: props.filters.status, search: search.value, ...overrides },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        }
    );
};

const setStatus = (status) => applyFilters({ status });

const applySearch = debounce(() => applyFilters(), 350);

watch(search, (value) => {
    // Skips the programmatic reset below, which already navigates on its own.
    if (value !== (props.filters.search ?? '')) applySearch();
});

const resetFilters = () => {
    applySearch.cancel();
    search.value = '';
    applyFilters({ status: 'all', search: '' });
};

const open = (quoteRequest) => router.get(route('administration.quote-requests.show', quoteRequest.id));

const location = (quoteRequest) => [quoteRequest.city, quoteRequest.county].filter(Boolean).join(', ') || '—';

const details = (quoteRequest) =>
    [quoteRequest.guest_count && `${quoteRequest.guest_count} invitați`, quoteRequest.budget_range].filter(Boolean).join(' · ');

const countdown = (days) => {
    if (days === null) return '';
    if (days < 0) return 'eveniment trecut';
    if (days === 0) return 'astăzi';

    return days === 1 ? 'mâine' : `în ${days} ${days % 100 >= 1 && days % 100 <= 19 ? '' : 'de '}zile`;
};

// An event close by leaves providers little time to send offers.
const urgent = (quoteRequest) =>
    ['pending_review', 'open'].includes(quoteRequest.status) && quoteRequest.days_until_event !== null && quoteRequest.days_until_event <= 14;

// created_at arrives as "d.m.Y H:i".
const date = (value) => value.split(' ')[0];
const time = (value) => value.split(' ')[1];
</script>

<template>
    <Head title="Cereri de ofertă" />
    <Layout title="Cereri de ofertă" :breadcrumbs="['Administrare', 'Cereri de ofertă']">
        <div class="space-y-5">
            <!-- Status cards double as filters -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    :aria-pressed="filters.status === tab.key"
                    class="group rounded-2xl border bg-white p-4 text-left transition-all duration-200 hover:-translate-y-0.5 hover:shadow-ivt-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    :class="filters.status === tab.key ? 'border-primary ring-4 ring-primary/10' : 'border-ivt-line hover:border-primary/30'"
                    @click="setStatus(tab.key)"
                >
                    <span class="flex items-center justify-between">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="tab.tone">
                            <component :is="tab.icon" class="h-5 w-5" />
                        </span>
                        <span v-if="tab.key !== 'all'" class="text-xs font-semibold tabular-nums text-ivt-ink-faint">{{ share(tab.key) }}%</span>
                    </span>
                    <span class="mt-3 block text-2xl font-bold leading-none tabular-nums text-ivt-ink">{{ counts[tab.key] ?? 0 }}</span>
                    <span class="mt-1.5 block text-[13px] font-medium text-ivt-ink-soft">{{ tab.label }}</span>
                </button>
            </div>

            <div class="overflow-hidden rounded-2xl border border-ivt-line bg-white shadow-ivt-soft">
                <div class="flex flex-col gap-3 border-b border-ivt-line p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative w-full sm:max-w-sm">
                        <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Caută titlu, nume, email, telefon..."
                            aria-label="Caută cereri de ofertă"
                            class="w-full rounded-full border-ivt-line bg-white shadow-sm shadow-ivt-ink/5 hover:border-primary/40 py-2.5 pl-10 pr-10 text-sm text-ivt-ink placeholder:text-ivt-ink-faint focus:border-primary focus:ring-4 focus:ring-primary/10"
                        />
                        <button
                            v-if="search"
                            type="button"
                            aria-label="Șterge căutarea"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full p-1 text-ivt-ink-faint hover:bg-ivt-paper-3 hover:text-ivt-ink"
                            @click="search = ''"
                        >
                            <IconX class="h-4 w-4" />
                        </button>
                    </div>
                    <div class="flex items-center gap-3 text-[13px] text-ivt-ink-soft">
                        <span class="tabular-nums"><span class="font-semibold text-ivt-ink">{{ quoteRequests.total }}</span> {{ quoteRequests.total === 1 ? 'rezultat' : 'rezultate' }}</span>
                        <button v-if="isFiltered" type="button" class="font-semibold text-primary hover:text-primary-bright" @click="resetFilters">
                            Resetează filtrele
                        </button>
                    </div>
                </div>

                <div class="transition-opacity duration-200" :class="loading && 'pointer-events-none opacity-50'">
                    <div v-if="quoteRequests.data.length === 0" class="flex flex-col items-center px-4 py-16 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ivt-paper-2 text-ivt-ink-faint">
                            <IconMagnifyingGlassMinus class="h-6 w-6" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-ivt-ink">Nicio cerere găsită</p>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Nu există cereri pentru acest filtru.</p>
                    </div>

                    <ul v-else class="divide-y divide-ivt-line">
                        <li
                            v-for="quoteRequest in quoteRequests.data"
                            :key="quoteRequest.id"
                            class="group grid cursor-pointer grid-cols-[1fr_auto] items-center gap-x-4 gap-y-3 px-4 py-3.5 transition-colors lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.6fr)_minmax(0,1.3fr)_minmax(0,1.3fr)_8rem_6rem_1.25rem]"
                            :class="quoteRequest.status === 'pending_review' ? 'bg-warning-50 hover:bg-warning-100' : 'hover:bg-ivt-paper-2/60'"
                            @click="open(quoteRequest)"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-brand-soft text-primary">
                                    <IconChatText class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <Link
                                        :href="route('administration.quote-requests.show', quoteRequest.id)"
                                        class="block truncate text-sm font-semibold text-ivt-ink group-hover:text-primary"
                                        :title="quoteRequest.title"
                                        @click.stop
                                    >
                                        {{ quoteRequest.title }}
                                    </Link>
                                    <p class="truncate text-xs text-ivt-ink-faint">{{ quoteRequest.category ?? '—' }}</p>
                                </div>
                            </div>

                            <div class="hidden min-w-0 lg:block">
                                <p class="truncate text-sm text-ivt-ink">{{ quoteRequest.name }}</p>
                                <p class="truncate text-xs text-ivt-ink-soft" :title="quoteRequest.email ?? quoteRequest.phone">{{ quoteRequest.email ?? quoteRequest.phone }}</p>
                            </div>

                            <div class="order-last col-span-2 min-w-0 lg:order-none lg:col-span-1">
                                <p class="flex items-center gap-1.5 text-[13px]" :class="urgent(quoteRequest) ? 'font-semibold text-danger-600' : 'text-ivt-ink'">
                                    <IconCalendarBlank class="h-3.5 w-3.5 flex-none text-ivt-ink-faint" />
                                    <span class="truncate">
                                        {{ quoteRequest.event_date ?? 'Fără dată' }}
                                        <span v-if="quoteRequest.event_date" class="text-xs font-normal">· {{ countdown(quoteRequest.days_until_event) }}</span>
                                    </span>
                                </p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ivt-ink-soft">
                                    <IconMapPin class="h-3.5 w-3.5 flex-none text-ivt-ink-faint" />
                                    <span class="truncate">{{ location(quoteRequest) }}</span>
                                </p>
                            </div>

                            <p class="hidden truncate text-[13px] text-ivt-ink-soft lg:block" :title="details(quoteRequest)">{{ details(quoteRequest) || '—' }}</p>

                            <div class="justify-self-end lg:justify-self-start"><StatusBadge :status="quoteRequest.status" /></div>

                            <div class="hidden text-xs tabular-nums lg:block" title="Trimisă">
                                <p class="font-medium text-ivt-ink">{{ date(quoteRequest.created_at) }}</p>
                                <p class="text-ivt-ink-faint">{{ time(quoteRequest.created_at) }}</p>
                            </div>

                            <IconCaretRight class="hidden h-5 w-5 text-ivt-ink-faint transition-all group-hover:translate-x-0.5 group-hover:text-primary lg:block" />
                        </li>
                    </ul>
                </div>
            </div>

            <Pagination :name="quoteRequests" :links="quoteRequests.links" v-if="quoteRequests.total > quoteRequests.per_page" />
        </div>
    </Layout>
</template>
