<script setup>
import AppSearch from '@/Components/App/AppSearch.vue';
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    IconPlus,
    IconMapPin,
    IconCalendarBlank,
    IconUsers,
    IconMagnifyingGlass,
    IconArrowRight,
    IconMoney,
    IconClock,
    IconX,
    IconCaretUpDown,
    IconCheck,
    IconClipboardList,
} from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const props = defineProps({
    quoteRequests: { type: Array, default: () => [] },
    stats: {
        type: Object,
        default: () => ({ total: 0, pending: 0, active: 0, withOffers: 0, closed: 0 }),
    },
});

// One colour per status, used by the badge, the row's icon tile and the filter dots.
const STATUS_META = {
    pending_review: {
        group: 'pending',
        label: 'În verificare',
        dot: 'bg-warning-500',
        badge: 'bg-warning-50 text-warning-700 ring-1 ring-warning-200',
        tile: 'bg-warning-50 text-warning-600',
        accent: 'before:bg-warning-400',
        cover: 'from-warning-400 to-warning-600',
    },
    open: {
        group: 'published',
        label: 'Activă',
        dot: 'bg-success-500',
        badge: 'bg-success-50 text-success-700 ring-1 ring-success-200',
        tile: 'bg-success-50 text-success-600',
        accent: 'before:bg-success-500',
        cover: 'from-success-500 to-success-700',
    },
    closed: {
        group: 'closed',
        label: 'Închisă',
        dot: 'bg-ivt-ink-faint',
        badge: 'bg-ivt-paper-2 text-ivt-ink-soft ring-1 ring-ivt-line',
        tile: 'bg-ivt-paper-2 text-ivt-ink-faint',
        accent: 'before:bg-ivt-line',
        cover: 'from-ivt-ink-soft to-ivt-ink',
    },
    rejected: {
        group: 'closed',
        label: 'Respinsă',
        dot: 'bg-danger-500',
        badge: 'bg-danger-50 text-danger-700 ring-1 ring-danger-200',
        tile: 'bg-danger-50 text-danger-600',
        accent: 'before:bg-danger-400',
        cover: 'from-danger-400 to-danger-600',
    },
};
const statusMeta = (status) => STATUS_META[status] ?? STATUS_META.closed;

const tabs = computed(() => [
    { key: 'all', label: 'Toate', count: props.stats.total, dot: 'bg-gradient-to-br from-primary to-ivt-blue' },
    { key: 'pending', label: 'În așteptare', count: props.stats.pending, dot: 'bg-warning-500' },
    { key: 'published', label: 'Publicate', count: props.stats.active, dot: 'bg-success-500' },
    { key: 'closed', label: 'Închise', count: props.stats.closed, dot: 'bg-ivt-ink-faint' },
]);

const currentTab = computed(() => tabs.value.find((tab) => tab.key === activeTab.value) ?? tabs.value[0]);

const activeTab = ref('all');
const search = ref('');

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    return props.quoteRequests.filter((qr) => {
        const matchesTab = activeTab.value === 'all' || statusMeta(qr.status).group === activeTab.value;
        if (!matchesTab) return false;
        if (!term) return true;
        return [qr.title, qr.category, qr.city, qr.county]
            .filter(Boolean)
            .some((field) => field.toLowerCase().includes(term));
    });
});


// The filled-in facts of a request, for the phone card's tiles.
const details = (qr) => [
    { label: 'Data', value: qr.event_date, icon: IconCalendarBlank },
    { label: 'Locație', value: [qr.city, qr.county].filter(Boolean).join(', '), icon: IconMapPin },
    { label: 'Invitați', value: qr.guest_count, icon: IconUsers },
    { label: 'Buget', value: qr.budget_range, icon: IconMoney },
].filter((detail) => detail.value);

// Where a request is on its way: sent -> review -> live -> offers.
const stage = (qr) => {
    if (qr.status === 'rejected') return { step: 2, bar: 'bg-danger-500', text: 'text-danger-700', label: 'Respinsă la verificare' };
    if (qr.status === 'closed') return { step: 4, bar: 'bg-ivt-ink-faint', text: 'text-ivt-ink-faint', label: 'Închisă' };
    if (qr.status === 'pending_review') return { step: 2, bar: 'bg-warning-500', text: 'text-warning-700', label: 'În verificare · de obicei sub 24 de ore' };
    if (qr.offers_count) return { step: 4, bar: 'bg-success-500', text: 'text-success-700', label: 'Ai primit oferte' };
    return { step: 3, bar: 'bg-success-500', text: 'text-success-700', label: 'Vizibilă furnizorilor · așteptăm oferte' };
};

const codeFor = (id) => `Cererea #${id}`;
</script>

<template>
    <Head title="Cererile mele" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- PAGE HERO -->
            <!-- Phones: title, then search + status tabs that stay under the app bar while scrolling. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Cererile mele</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">
                        {{ stats.total ? `${stats.active} ${stats.active === 1 ? 'activă' : 'active'} · ${stats.withOffers} oferte primite` : 'Primești oferte direct de la furnizori' }}
                    </p>
                </div>
            </header>

            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <AppSearch v-model="search" compact bordered placeholder="Titlu, categorie sau oraș…" />
                    <div class="scroll-row mt-2.5 !gap-2 !pb-0">
                        <button v-for="tab in tabs" :key="tab.key" type="button" class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-1.5 text-[13px] font-semibold transition-colors" :class="activeTab === tab.key ? 'bg-primary text-white shadow-glow-primary' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'" :aria-pressed="activeTab === tab.key" @click="activeTab = tab.key">
                            {{ tab.label }} <span class="ml-1 tabular-nums opacity-60">{{ tab.count }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <section class="hidden lg:block relative z-30 pt-4">
                <div class="pointer-events-none absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_bottom,#000_55%,transparent)]">
                    <div class="absolute -left-40 -top-40 h-[520px] w-[520px] rounded-full bg-primary/15 blur-3xl animate-float-slow" />
                    <div class="absolute -right-32 top-10 h-[460px] w-[460px] rounded-full bg-ivt-blue/15 blur-3xl animate-float-slower" />
                    <div class="absolute bottom-0 left-1/3 h-[320px] w-[320px] rounded-full bg-ivt-accent-bright/15 blur-3xl animate-float-slower" />
                    <div
                        class="absolute inset-0 opacity-[0.35]"
                        style="background-image: radial-gradient(rgba(11,16,32,0.12) 1px, transparent 1px); background-size: 22px 22px; mask-image: radial-gradient(ellipse 70% 60% at 30% 30%, #000 30%, transparent 75%);"
                    />
                </div>

                <div class="relative mx-auto max-w-[1600px] px-6 pb-2 lg:px-8 lg:pb-2">
                    <nav class="flex items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                        <Link href="/" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <Link :href="route('profile.show')" class="transition-colors hover:text-primary">Contul meu</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="text-ivt-ink-soft">Cererile mele</span>
                    </nav>

                    <div class="mt-3 grid items-end gap-x-10 gap-y-4 lg:grid-cols-[1fr_auto]">
                      <div>
                        <h1 class="text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">
                            Cererile tale de ofertă,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">într-un singur loc.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">
                            Urmărește statusul fiecărei cereri publicate și ofertele primite de la furnizori.
                        </p>
                      </div>

                        <div v-if="quoteRequests.length" class="ring-gradient relative z-20 grid w-[520px] max-w-full gap-1.5 rounded-[22px] border border-ivt-line bg-white p-2 shadow-ivt-soft transition-shadow focus-within:shadow-ivt-deep hover:shadow-ivt-deep sm:grid-cols-[1fr_auto]">
                            <label class="group flex h-full cursor-text items-center gap-3 rounded-2xl px-4 py-2.5 transition-colors hover:bg-ivt-paper-2">
                                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-ivt-blue transition-colors group-focus-within:bg-brand group-focus-within:text-white group-hover:bg-white">
                                    <IconMagnifyingGlass class="h-[18px] w-[18px]" />
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">Cerere</span>
                                    <input
                                        v-model="search"
                                        type="text"
                                        placeholder="titlu, categorie sau oraș…"
                                        autocomplete="off"
                                        class="w-full truncate border-0 bg-transparent p-0 text-[14.5px] font-semibold text-ivt-ink placeholder:font-semibold placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0"
                                    />
                                </span>
                                <button
                                    v-if="search"
                                    type="button"
                                    class="flex h-6 w-6 flex-none items-center justify-center rounded-full text-ivt-ink-faint transition-colors hover:bg-ivt-paper-3 hover:text-ivt-ink"
                                    aria-label="Șterge căutarea"
                                    @click.prevent="search = ''"
                                >
                                    <IconX class="h-3.5 w-3.5" />
                                </button>
                            </label>
                            <a href="#cereri" class="btn-brand whitespace-nowrap rounded-2xl px-7 py-3.5 text-sm font-bold">
                                {{ search ? `${filtered.length} rezultate` : 'Vezi cererile' }}
                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </a>
                        </div>
                    </div>
                </div>

            </section>

            <section id="cereri" class="scroll-mt-24 lg:scroll-mt-36 pb-10 pt-4 sm:pb-12 lg:pt-0">
                <div class="mx-auto max-w-[1600px] px-3 sm:px-6 lg:px-8">
                    <div v-if="quoteRequests.length" class="mb-6 hidden space-y-4 lg:block">
                        <div class="flex items-center justify-between gap-4">
                        <div class="inline-grid grid-flow-col auto-cols-fr gap-1 rounded-full bg-ivt-paper-3 p-1" role="tablist">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === tab.key"
                                class="pressable flex min-w-0 items-center justify-center gap-2 whitespace-nowrap rounded-full px-5 py-2.5 text-[13.5px] font-semibold transition-all"
                                :class="activeTab === tab.key ? 'bg-white text-primary shadow-ivt-soft' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                                @click="activeTab = tab.key"
                            >
                                <span class="truncate">{{ tab.label }}</span>
                                <span class="tabular-nums opacity-60">{{ tab.count }}</span>
                            </button>
                        </div>
                        <Link :href="route('quote-requests.create')" class="btn-brand inline-flex flex-none rounded-2xl px-6 py-3 text-sm font-bold">
                            <IconPlus class="h-4 w-4" stroke-width="2.5" />
                            Publică o cerere nouă
                        </Link>
                        </div>
                    </div>

            <!-- One tappable card per request: status, progress and offers at a glance. -->
            <ul v-if="filtered.length" class="grid grid-cols-1 gap-4 pb-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4 lg:pb-16">
                <li v-for="qr in filtered" :key="qr.id" class="min-w-0">
                    <Link
                        :href="route('quote-requests.show', qr.id)"
                        class="pressable group flex h-full flex-col rounded-[24px] bg-white p-4 shadow-ivt-soft ring-1 ring-ivt-line transition-all duration-300 lg:hover:-translate-y-1 lg:hover:shadow-ivt-deep"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl" :class="statusMeta(qr.status).tile">
                                <component :is="categoryIcon(qr.category_slug)" class="h-[22px] w-[22px]" stroke-width="1.5" />
                            </span>
                            <p class="min-w-0 flex-1 truncate text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">{{ qr.category }}<template v-if="qr.package_size > 1"> · pachet</template></p>
                            <span class="inline-flex flex-none items-center gap-1.5 rounded-full px-2.5 py-1 text-[12px] font-bold" :class="statusMeta(qr.status).badge">
                                <span class="relative flex h-2 w-2">
                                    <span v-if="qr.status === 'open'" class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-60" :class="statusMeta(qr.status).dot" />
                                    <span class="relative h-2 w-2 rounded-full" :class="statusMeta(qr.status).dot" />
                                </span>
                                {{ statusMeta(qr.status).label }}
                            </span>
                        </div>

                        <h2 class="mt-4 line-clamp-2 break-words font-display text-[18px] !font-extrabold leading-tight text-ivt-ink transition-colors group-hover:text-primary">{{ qr.title }}</h2>

                        <p v-if="details(qr).length" class="mt-2.5 flex flex-wrap items-center gap-x-3.5 gap-y-1 text-[13px] text-ivt-ink-soft">
                            <span v-for="detail in details(qr)" :key="detail.label" class="inline-flex min-w-0 items-center gap-1.5">
                                <component :is="detail.icon" class="h-4 w-4 flex-none text-ivt-ink-faint" />
                                <span class="truncate">{{ detail.value }}</span>
                            </span>
                        </p>

                        <!-- Progress -->
                        <div class="mt-5">
                            <div class="flex gap-1.5" aria-hidden="true">
                                <span v-for="n in 4" :key="n" class="h-1.5 flex-1 rounded-full" :class="n <= stage(qr).step ? stage(qr).bar : 'bg-ivt-paper-3'" />
                            </div>
                            <p class="mt-2 text-[12.5px] font-semibold" :class="stage(qr).text">{{ stage(qr).label }}</p>
                        </div>

                        <!-- Offers -->
                        <div class="mt-auto flex items-center gap-3 border-t border-dashed border-ivt-line pt-4" style="margin-top: 1.25rem">
                            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl font-display text-[19px] font-bold tabular-nums" :class="qr.offers_count ? 'bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent' : 'bg-ivt-paper-2 text-ivt-ink-faint'">
                                <IconClock v-if="qr.status === 'pending_review'" class="h-5 w-5" />
                                <template v-else>{{ qr.offers_count }}</template>
                            </span>
                            <p class="min-w-0 flex-1 text-[13.5px] font-semibold leading-snug text-ivt-ink">
                                <template v-if="qr.status === 'pending_review'">Ofertele apar după aprobare</template>
                                <template v-else-if="qr.offers_count">{{ qr.offers_count === 1 ? 'ofertă primită' : 'oferte primite' }}</template>
                                <template v-else>Nicio ofertă încă</template>
                                <span class="block text-[12px] font-normal text-ivt-ink-faint">{{ qr.created_at_human }} · {{ codeFor(qr.id) }}</span>
                            </p>
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-primary text-white transition-transform duration-300 group-hover:translate-x-0.5">
                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </span>
                        </div>
                    </Link>
                </li>
            </ul>

            <div v-else class="flex flex-col items-center justify-center px-6 py-12 text-center max-lg:pb-8 max-lg:pt-4 lg:pb-24 lg:pt-8">
                <div class="relative mb-2 flex h-32 w-32 items-center justify-center" aria-hidden="true">
                    <span class="absolute inset-0 rounded-full bg-gradient-to-br from-primary/20 to-ivt-blue/20 blur-xl" />
                    <span class="absolute inset-3 rounded-full border border-primary/15 bg-white/60" />
                    <span class="absolute inset-7 rounded-full bg-gradient-to-br from-primary-bright to-primary shadow-glow-primary" />
                    <IconClipboardList class="relative h-9 w-9 text-white" />
                </div>
                <p class="mt-3 font-display text-[24px] !font-bold tracking-tight text-ivt-ink sm:text-[28px]">
                    {{ quoteRequests.length ? 'Nicio cerere găsită' : 'Nicio cerere trimisă încă' }}
                </p>
                <p class="mt-2 max-w-[19rem] text-[14.5px] leading-relaxed text-ivt-ink-soft sm:max-w-md sm:text-[15.5px]">
                    {{ quoteRequests.length ? 'Încearcă alt termen de căutare sau alege un alt filtru de status.' : 'Spune-ne ce cauți și primești oferte direct de la furnizori.' }}
                </p>
                <Link :href="route('quote-requests.create')" class="pressable mt-7 inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-b from-primary-bright to-primary px-7 py-3.5 text-sm font-bold text-white shadow-[0_14px_28px_-12px_rgba(90,24,214,0.55)] max-lg:h-12 max-lg:w-full max-lg:max-w-xs max-lg:text-[15px]">
                    <IconPlus class="h-4 w-4" /> Publică o cerere nouă
                </Link>
            </div>

                </div>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
