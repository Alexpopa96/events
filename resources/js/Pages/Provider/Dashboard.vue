<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import TrendChart from '@/Components/Provider/TrendChart.vue';
import { animateCountUp } from '@/Composables/useCountUp';
import {
    IconEye,
    IconPhone,
    IconChatCircle,
    IconClipboardList,
    IconCheckCircle,
    IconFileText,
    IconStorefront,
    IconArrowRight,
    IconTrendUp,
    IconPlus,
    IconStarFilled,
} from '@/icons';
import { ivt, primary } from '@/palette';

const props = defineProps({
    profile: Object,
    subscription: Object,
    lastInvoice: Object,
    stats: Object,
    trend: Array,
    listings: Array,
    reviews: Object,
    leads: Array,
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);

const card = 'rounded-3xl border border-ivt-line bg-white p-5 sm:p-6 shadow-sm shadow-ivt-ink/5';

const sum = (values) => values.reduce((total, value) => total + value, 0);

// Sparkline path in a 100×28 box.
const sparkline = (values) => {
    const max = Math.max(1, ...values);
    return values
        .map((v, i) => `${i === 0 ? 'M' : 'L'} ${((i / Math.max(values.length - 1, 1)) * 100).toFixed(1)} ${(26 - (v / max) * 24).toFixed(1)}`)
        .join(' ');
};

// Totals are all-time; the trend (where the metric has one) covers the last 30 days.
const statCards = computed(() =>
    [
        { key: 'views', label: 'Vizualizări anunțuri', icon: IconEye },
        { key: 'phone_clicks', label: 'Click-uri telefon', icon: IconPhone },
        { key: 'whatsapp_clicks', label: 'Click-uri WhatsApp', icon: IconChatCircle },
        { key: 'quote_interest', label: 'Interes cereri de ofertă', icon: IconClipboardList },
    ].map((item) => {
        const series = item.key === 'quote_interest' ? null : (props.trend ?? []).map((day) => day[item.key]);

        return {
            ...item,
            value: props.stats?.[item.key] ?? 0,
            week: series ? sum(series.slice(-7)) : null,
            path: series ? sparkline(series) : null,
        };
    }),
);

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const displayedStats = reactive({});

// Set on the client only, so the server render never disagrees with the visitor's clock.
const greeting = ref('Bună');
const today = ref('');

onMounted(() => {
    const now = new Date();
    greeting.value = now.getHours() < 11 ? 'Bună dimineața' : now.getHours() < 18 ? 'Bună ziua' : 'Bună seara';
    today.value = now.toLocaleDateString('ro-RO', { weekday: 'long', day: 'numeric', month: 'long' });
});

const lastWeek = computed(() => {
    const days = (props.trend ?? []).slice(-7);

    return {
        views: sum(days.map((day) => day.views)),
        contacts: sum(days.map((day) => day.phone_clicks + day.whatsapp_clicks)),
    };
});

onMounted(() => {
    statCards.value.forEach((card) => {
        displayedStats[card.key] = 0;
        animateCountUp(card.value, (v) => (displayedStats[card.key] = v));
    });
});

const statusMeta = {
    draft: { label: 'Ciornă', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    pending_review: { label: 'În verificare', class: 'bg-ivt-blue/20 text-ivt-blue' },
    published: { label: 'Publicat', class: 'bg-success-100 text-success-700' },
    rejected: { label: 'Respins', class: 'bg-danger-100 text-danger-700' },
    archived: { label: 'Arhivat', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

const subscriptionStatusMeta = {
    active: { label: 'Activ', class: 'bg-success-100 text-success-700' },
    past_due: { label: 'Plată restantă', class: 'bg-danger-100 text-danger-700' },
    canceled: { label: 'Anulat', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    expired: { label: 'Expirat', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

const invoiceStatusMeta = {
    paid: { label: 'Plătită', class: 'bg-success-100 text-success-700' },
    pending: { label: 'În așteptare', class: 'bg-ivt-blue/20 text-ivt-blue' },
    failed: { label: 'Eșuată', class: 'bg-danger-100 text-danger-700' },
    refunded: { label: 'Rambursată', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

// Circumference of the r=42 score ring.
const ring = 2 * Math.PI * 42;
</script>

<template>
    <ProviderLayout title="Prezentare">
        <div v-if="!profile" class="max-w-lg mx-auto text-center py-20">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-ivt-paper-2 text-primary">
                <IconStorefront class="h-6 w-6" />
            </span>
            <h2 class="font-display text-2xl text-ivt-ink mt-4 mb-2">Profilul tău e aproape gata</h2>
            <p class="text-sm text-ivt-ink-soft">Nu am găsit încă un profil de companie asociat contului tău. Contactează-ne dacă vezi acest mesaj — ar trebui să fie creat automat la înregistrare.</p>
        </div>

        <div v-else class="space-y-5">
            <!-- Hero -->
            <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-night via-primary-deep to-primary p-6 sm:p-8 lg:p-10 text-white shadow-ivt-deep">
                <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(rgba(255,255,255,0.14)_1px,transparent_1px)] [background-size:22px_22px] [mask-image:linear-gradient(to_left,black,transparent_70%)]" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-20 -top-28 -z-10 h-96 w-96 rounded-full bg-ivt-blue/45 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-32 left-1/4 -z-10 h-72 w-72 rounded-full bg-primary-bright/35 blur-3xl" aria-hidden="true"></div>

                <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div class="min-w-0">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-white text-sm font-bold text-primary shadow-lg shadow-black/20">
                                {{ initials(profile.company_name) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold">{{ profile.company_name }}</p>
                                <p class="min-h-4 text-xs text-white/65 first-letter:uppercase">{{ today }}</p>
                            </div>
                        </div>

                        <h2 class="mt-6 font-display text-3xl leading-tight text-white sm:text-5xl">{{ greeting }}, {{ firstName }}</h2>
                        <p v-if="lastWeek.views || lastWeek.contacts" class="mt-3 max-w-lg text-sm sm:text-base text-white/75">
                            În ultimele 7 zile:
                            <span class="font-semibold text-white tabular-nums">{{ lastWeek.views }}</span> vizualizări și
                            <span class="font-semibold text-white tabular-nums">{{ lastWeek.contacts }}</span> click-uri de contact.
                        </p>
                        <p v-else class="mt-3 max-w-lg text-sm sm:text-base text-white/75">Iată cum merg anunțurile tale.</p>

                        <div class="mt-6 flex flex-wrap gap-3">
                            <Link :href="route('provider.listings.create')" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-3 text-sm font-semibold text-primary shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl">
                                <IconPlus class="h-4 w-4" /> Anunț nou
                            </Link>
                            <Link :href="route('provider.leads.index')" class="group inline-flex items-center gap-1.5 rounded-full bg-white/10 px-5 py-3 text-sm font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white/20">
                                Cereri clienți <IconArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                            </Link>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl bg-white/10 ring-1 ring-white/20 backdrop-blur-md">
                        <Link :href="route('provider.subscription.index')" class="group block p-5 transition hover:bg-white/10">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/65">Abonament</p>
                                <span v-if="subscription" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="subscriptionStatusMeta[subscription.status]?.class">
                                    {{ subscriptionStatusMeta[subscription.status]?.label ?? subscription.status }}
                                </span>
                            </div>
                            <div class="mt-2 flex items-end justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-display text-2xl">{{ subscription?.plan_name ?? 'Niciun abonament activ' }}</p>
                                    <p v-if="subscription?.ends_at" class="mt-1 text-xs text-white/65">Expiră la {{ subscription.ends_at }}</p>
                                </div>
                                <IconArrowRight class="h-5 w-5 flex-none text-white/60 transition group-hover:translate-x-0.5 group-hover:text-white" />
                            </div>
                        </Link>

                        <div v-if="lastInvoice" class="flex items-center gap-3 border-t border-white/15 p-5">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-white/15">
                                <IconFileText class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold tabular-nums">{{ lastInvoice.amount }} {{ lastInvoice.currency }}</p>
                                <p class="truncate text-xs text-white/65">
                                    {{ lastInvoice.number }}<template v-if="lastInvoice.issued_at"> · {{ lastInvoice.issued_at }}</template>
                                </p>
                            </div>
                            <span class="flex-none rounded-full px-2.5 py-0.5 text-xs font-medium" :class="invoiceStatusMeta[lastInvoice.status]?.class">
                                {{ invoiceStatusMeta[lastInvoice.status]?.label ?? lastInvoice.status }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Stat cards -->
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
                <div
                    v-for="stat in statCards"
                    :key="stat.key"
                    class="group flex flex-col rounded-3xl border border-ivt-line bg-white p-4 sm:p-5 shadow-sm shadow-ivt-ink/5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-ivt-ink/10"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-medium text-ivt-ink-soft">{{ stat.label }}</p>
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-white">
                            <component :is="stat.icon" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-1 text-3xl font-semibold tracking-tight text-ivt-ink tabular-nums">{{ displayedStats[stat.key] ?? 0 }}</p>

                    <div class="mt-auto pt-3">
                        <svg v-if="stat.path" viewBox="0 0 100 28" preserveAspectRatio="none" class="h-8 w-full" aria-hidden="true">
                            <path :d="stat.path" fill="none" :stroke="primary.DEFAULT" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                        </svg>
                        <p v-if="stat.week !== null" class="mt-2 flex items-center gap-1 text-xs" :class="stat.week ? 'text-success-700' : 'text-ivt-ink-faint'">
                            <IconTrendUp v-if="stat.week" class="h-3.5 w-3.5" />
                            +{{ stat.week }} în ultimele 7 zile
                        </p>
                        <p v-else class="text-xs text-ivt-ink-faint">Total de la început</p>
                    </div>
                </div>
            </div>

            <!-- Trend + profile score -->
            <div class="grid xl:grid-cols-3 gap-5">
                <section class="xl:col-span-2 min-w-0" :class="card">
                    <h3 class="font-display text-lg text-ivt-ink">Evoluție</h3>
                    <p class="mb-4 text-xs text-ivt-ink-soft">Ultimele 30 de zile</p>
                    <TrendChart :data="trend" />
                </section>

                <section class="flex flex-col" :class="card">
                    <h3 class="font-display text-lg text-ivt-ink">Scor profil</h3>

                    <div class="relative mx-auto mt-4 h-36 w-36">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" aria-hidden="true">
                            <circle cx="50" cy="50" r="42" fill="none" :stroke="ivt['paper-3']" stroke-width="10" />
                            <circle
                                v-if="profile.completion_score"
                                cx="50" cy="50" r="42" fill="none" :stroke="primary.DEFAULT" stroke-width="10" stroke-linecap="round"
                                :stroke-dasharray="ring"
                                :stroke-dashoffset="ring * (1 - profile.completion_score / 100)"
                            />
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-2xl font-semibold text-ivt-ink tabular-nums">{{ profile.completion_score }}%</span>
                    </div>

                    <p class="mt-4 text-center text-xs text-ivt-ink-soft">
                        Un profil complet primește mai multe click-uri pe telefon și WhatsApp din partea clienților.
                    </p>

                    <div v-if="profile.missing_fields.length" class="mt-4 flex flex-wrap justify-center gap-1.5">
                        <span v-for="field in profile.missing_fields" :key="field" class="rounded-full bg-ivt-paper-2 px-3 py-1 text-xs text-ivt-ink">
                            {{ field }}
                        </span>
                    </div>

                    <div class="mt-auto pt-5">
                        <Link :href="route('provider.profile.edit')" class="flex items-center justify-center gap-1.5 rounded-full bg-primary/10 px-4 py-2.5 text-sm font-semibold text-primary transition hover:bg-primary hover:text-white">
                            {{ profile.missing_fields.length ? 'Completează profilul' : 'Editează profilul' }}
                            <IconArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </section>
            </div>

            <!-- Listing performance -->
            <section :class="card">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-lg text-ivt-ink">Performanță anunțuri</h3>
                        <p class="text-xs text-ivt-ink-soft">{{ listings.length }} în total</p>
                    </div>
                    <Link :href="route('provider.listings.index')" class="text-xs font-semibold text-primary hover:underline">Vezi toate</Link>
                </div>

                <div v-if="listings.length" class="overflow-x-auto -mx-2">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] uppercase tracking-wide text-ivt-ink-faint">
                                <th class="px-3 py-2 font-semibold">Anunț</th>
                                <th class="px-3 py-2 font-semibold text-right">Vizualizări</th>
                                <th class="px-3 py-2 font-semibold text-right">Telefon</th>
                                <th class="px-3 py-2 font-semibold text-right">WhatsApp</th>
                                <th class="px-3 py-2 font-semibold">Conversie</th>
                                <th class="px-3 py-2 font-semibold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ivt-line">
                            <tr v-for="listing in listings" :key="listing.id" class="transition-colors duration-150 hover:bg-ivt-paper-2/60">
                                <td class="px-3 py-3 max-w-[16rem]">
                                    <p class="truncate font-medium text-ivt-ink">{{ listing.title }}</p>
                                    <p class="text-xs text-ivt-ink-soft">{{ listing.category }}</p>
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums text-ivt-ink-soft">{{ listing.views_count }}</td>
                                <td class="px-3 py-3 text-right tabular-nums text-ivt-ink-soft">{{ listing.phone_clicks }}</td>
                                <td class="px-3 py-3 text-right tabular-nums text-ivt-ink-soft">{{ listing.whatsapp_clicks }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="h-1.5 w-20 overflow-hidden rounded-full bg-ivt-paper-3">
                                            <span class="block h-full rounded-full bg-primary" :style="{ width: `${Math.min(100, listing.conversion_rate)}%` }"></span>
                                        </span>
                                        <span class="text-xs font-semibold tabular-nums text-ivt-ink">{{ listing.conversion_rate }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium" :class="statusMeta[listing.status]?.class">
                                        {{ statusMeta[listing.status]?.label ?? listing.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="py-8 text-center text-sm text-ivt-ink-soft">Nu ai încă niciun anunț publicat.</p>
            </section>

            <div class="grid lg:grid-cols-2 gap-5">
                <!-- Recent leads -->
                <section :class="card">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-display text-lg text-ivt-ink">Cereri de ofertă recente</h3>
                        <Link :href="route('provider.leads.index')" class="text-xs font-semibold text-primary hover:underline">Vezi toate</Link>
                    </div>

                    <div v-if="leads.length" class="space-y-1">
                        <div v-for="lead in leads" :key="lead.id" class="-mx-2 flex gap-3 rounded-2xl p-2 transition-colors hover:bg-ivt-paper-2/60">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">{{ initials(lead.name) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-ivt-ink">{{ lead.name }}</p>
                                    <span v-if="lead.contacted" class="flex flex-none items-center gap-1 text-xs font-medium text-success-700">
                                        <IconCheckCircle class="h-4 w-4" /> Contactat
                                    </span>
                                </div>
                                <p class="mt-0.5 line-clamp-2 text-xs text-ivt-ink-soft">{{ lead.message }}</p>
                                <p class="mt-1 text-[11px] text-ivt-ink-faint">
                                    {{ lead.category }} · <template v-if="lead.city">{{ lead.city }} · </template>{{ lead.created_at }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <p v-else class="py-8 text-center text-sm text-ivt-ink-soft">Nicio cerere deschisă momentan.</p>
                </section>

                <!-- Reviews & rating -->
                <section :class="card">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-display text-lg text-ivt-ink">Recenzii</h3>
                        <div v-if="reviews.average_rating" class="flex items-center gap-1 rounded-full bg-ivt-accent-soft px-3 py-1 text-sm font-semibold text-ivt-ink">
                            <IconStarFilled class="h-4 w-4 text-ivt-accent-bright" />
                            {{ reviews.average_rating }}
                            <span class="text-xs font-normal text-ivt-ink-soft">({{ reviews.count }})</span>
                        </div>
                    </div>

                    <div v-if="reviews.recent.length" class="space-y-1">
                        <div v-for="review in reviews.recent" :key="review.id" class="-mx-2 flex gap-3 rounded-2xl p-2 transition-colors hover:bg-ivt-paper-2/60">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-ivt-blue-soft text-xs font-semibold text-ivt-blue">{{ initials(review.author) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-ivt-ink">{{ review.author }}</p>
                                    <span class="flex flex-none items-center gap-0.5">
                                        <IconStarFilled v-for="n in 5" :key="n" class="h-3.5 w-3.5" :class="n <= review.rating ? 'text-ivt-accent-bright' : 'text-ivt-paper-3'" />
                                    </span>
                                </div>
                                <p v-if="review.comment" class="mt-0.5 line-clamp-2 text-xs text-ivt-ink-soft">{{ review.comment }}</p>
                                <p class="mt-1 text-[11px] text-ivt-ink-faint">{{ review.listing_title }} · {{ review.created_at }}</p>
                            </div>
                        </div>
                    </div>
                    <p v-else class="py-8 text-center text-sm text-ivt-ink-soft">Nicio recenzie încă.</p>
                </section>
            </div>
        </div>
    </ProviderLayout>
</template>
