<script setup>
import RichTextEditor from '@/Components/RichTextEditor.vue';
import RichContent from '@/Components/RichContent.vue';
import RequestDetails from '@/Components/QuoteRequests/RequestDetails.vue';
import OfferProposal from '@/Components/QuoteRequests/OfferProposal.vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { IconTag, IconMapPin, IconCalendarBlank, IconMoney, IconChats, IconLock, IconWarning, IconPhone, IconEnvelope, IconCurrency, IconClock, IconXCircle, IconSparkle, IconCheck, IconStarFilled, IconCircleNotch, IconScale, IconCaretRight } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import CountyLocalitySelect from '@/Components/CountyLocalitySelect.vue';
import ModalSelect from '@/Components/ModalSelect.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import Modal from '@/Components/Modal.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const props = defineProps({
    quoteRequest: Object,
    categories: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    eventTypes: { type: Array, default: () => [] },
    offers: { type: Array, default: () => [] },
    // `package` is a reserved word, so it's declared under that key but read via `pkg`.
    package: { type: Array, default: () => [] },
});

const pkg = computed(() => props.package);

// Every service of this submission (this request included), each with its own budget.
const services = computed(() => [
    { id: props.quoteRequest.id, category: props.quoteRequest.category, status: props.quoteRequest.status, budget_range: props.quoteRequest.budget_range },
    ...pkg.value,
].sort((a, b) => a.id - b.id));

const canEdit = computed(() => props.quoteRequest.status !== 'closed');

const requestCode = computed(() => `Cererea #${props.quoteRequest.id}`);

const eventTypeLabel = computed(() => props.eventTypes.find((type) => type.value === props.quoteRequest.event_type)?.label ?? props.quoteRequest.event_type);

const statusMetaFor = (status) => ({
    pending_review: { label: 'În așteptare', class: 'bg-ivt-blue/10 text-ivt-blue' },
    open: { label: 'Activă', class: 'bg-ivt-teal/10 text-ivt-teal' },
    rejected: { label: 'Respinsă', class: 'bg-primary/10 text-primary' },
    closed: { label: 'Închisă', class: 'bg-ivt-paper-2 text-ivt-ink-faint' },
}[status] ?? { label: status, class: 'bg-ivt-paper-2 text-ivt-ink-faint' });

const statusMeta = computed(() => statusMetaFor(props.quoteRequest.status));

const statusDescription = computed(() => ({
    pending_review: 'Cererea ta a fost trimisă și este în curs de verificare de către echipa noastră.',
    open: props.quoteRequest.direct_to
        ? `Cererea ta a ajuns la ${props.quoteRequest.direct_to}. Doar acest furnizor o vede.`
        : 'Cererea ta este activă și vizibilă furnizorilor din categoria și zona potrivită.',
    rejected: props.quoteRequest.rejection_reason
        ? `Cererea ta a fost respinsă. Motiv: ${props.quoteRequest.rejection_reason}`
        : 'Cererea ta a fost respinsă de echipa noastră.',
    closed: 'Această cerere este închisă și nu mai primește oferte noi.',
}[props.quoteRequest.status] ?? ''));

const daysLeft = computed(() => {
    if (props.quoteRequest.status !== 'open' || !props.quoteRequest.event_date_iso) return null;
    const diff = Math.ceil((new Date(props.quoteRequest.event_date_iso) - new Date()) / 86400000);
    return diff >= 0 ? diff : null;
});

// ---- Offers ----------------------------------------------------------------

const offerStatusMeta = {
    sent: { label: 'Nouă', class: 'bg-ivt-blue/15 text-ivt-blue', icon: IconCurrency },
    viewed: { label: 'Nouă', class: 'bg-ivt-blue/15 text-ivt-blue', icon: IconCurrency },
    accepted: { label: 'Acceptată', class: 'bg-ivt-teal/15 text-ivt-teal', icon: IconCheck },
    declined: { label: 'Refuzată', class: 'bg-primary/10 text-primary', icon: IconXCircle },
    expired: { label: 'Expirată', class: 'bg-ivt-paper-2 text-ivt-ink-faint', icon: IconClock },
};

const hasAcceptedOffer = computed(() => props.offers.some((offer) => offer.status === 'accepted'));

const busyOfferId = ref(null);

const acceptOffer = (offer) => {
    if (busyOfferId.value) return;
    busyOfferId.value = offer.id;
    router.post(route('offers.accept', offer.id), {}, {
        preserveScroll: true,
        onFinish: () => { busyOfferId.value = null; },
    });
};

const offerToDecline = ref(null);
const declineReason = ref('');

const confirmDeclineOffer = () => {
    if (busyOfferId.value) return;
    busyOfferId.value = offerToDecline.value.id;
    router.post(route('offers.decline', offerToDecline.value.id), { reason: declineReason.value.trim() || null }, {
        preserveScroll: true,
        onFinish: () => { busyOfferId.value = null; offerToDecline.value = null; declineReason.value = ''; },
    });
};

// ---- Phone layout ----------------------------------------------------------

const mobileTab = ref(props.offers.length ? 'offers' : 'details');
// Links that end in #oferte (notifications, emails) open the offers and bring them into view.
const phoneOffers = ref(null);
onMounted(() => {
    if (window.location.hash !== '#oferte') return;
    mobileTab.value = 'offers';
    nextTick(() => {
        const target = window.matchMedia('(min-width: 1024px)').matches ? document.getElementById('oferte') : phoneOffers.value;
        target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});

const isWaiting = (offer) => offer.status === 'sent' || offer.status === 'viewed';

const tiles = computed(() => [
    { label: 'Oferte', value: props.quoteRequest.status === 'pending_review' ? '—' : props.offers.length },
    { label: 'Zile rămase', value: daysLeft.value ?? '—' },
    { label: 'Invitați', value: props.quoteRequest.guest_count || '—' },
]);

const facts = computed(() => [
    { label: 'Categorie', value: props.quoteRequest.category, icon: IconTag },
    { label: 'Tip eveniment', value: props.quoteRequest.event_type ? eventTypeLabel.value : null, icon: IconSparkle },
    { label: 'Locație', value: [props.quoteRequest.city, props.quoteRequest.county].filter(Boolean).join(', '), icon: IconMapPin },
    { label: 'Data evenimentului', value: props.quoteRequest.event_date, icon: IconCalendarBlank },
    { label: 'Buget estimat', value: props.quoteRequest.budget_range, icon: IconMoney },
    { label: 'Publicată', value: props.quoteRequest.created_at, icon: IconClock },
].filter((fact) => fact.value));

// ---- Inline edit form ----------------------------------------------------

const editing = ref(false);

const guestCountOptions = ['Sub 50', '50 - 100', '100 - 200', 'Peste 200'];

const preferenceOptions = [
    { value: 'Preț competitiv', desc: 'Vreau oferte în bugetul stabilit' },
    { value: 'Experiență dovedită', desc: 'Portofoliu bogat, ani de activitate' },
    { value: 'Disponibilitate rapidă', desc: 'Răspuns și confirmare în cel mai scurt timp' },
    { value: 'Recenzii excelente', desc: 'Rating minim 4.5 din partea altor clienți' },
];

const contactMethods = [
    { value: 'Telefon', icon: IconPhone },
    { value: 'WhatsApp', icon: IconChats },
    { value: 'Email', icon: IconEnvelope },
];

// See App\Http\Controllers\QuoteRequests\Update: category/event type/location
// decide who the request is shown to, so changing them on an already-approved
// request sends it back through review. Budget, preferences and contact
// details apply immediately. A rejected request always goes back to review.
const noticeText = computed(() => {
    if (props.quoteRequest.status === 'rejected') {
        return 'Cererea ta a fost respinsă. Orice modificare o retrimite spre verificare înainte de a redeveni vizibilă furnizorilor.';
    }
    return 'Dacă schimbi categoria, tipul de eveniment sau locația, cererea va trece din nou prin verificare înainte de a redeveni vizibilă furnizorilor. Modificările la buget, preferințe sau contact se aplică imediat.';
});

const formFieldsFrom = (qr) => ({
    category_id: qr.category_id,
    title: qr.title,
    message: qr.message,
    event_type: qr.event_type ?? '',
    event_date: qr.event_date_iso ?? '',
    county_id: qr.county_id,
    locality_id: qr.locality_id,
    guest_count: qr.guest_count ?? '',
    budget_range: qr.budget_range ?? '',
    preferences: qr.preferences ?? [],
    notes: qr.notes ?? '',
    name: qr.name,
    email: qr.email,
    phone: qr.phone,
    contact_method: qr.contact_method ?? 'Telefon',
    platform_only: qr.platform_only ?? false,
});

const form = useForm(formFieldsFrom(props.quoteRequest));

const flexibleDate = ref(!props.quoteRequest.event_date_iso);
watch(flexibleDate, (flexible) => {
    if (flexible) form.event_date = '';
});

// The stored budget_range is a single free-form string (e.g. "3.000 – 5.000
// lei") composed from two numbers at creation time — split it back out so
// the edit form can offer the same two-input layout as the create wizard.
const parseBudget = (value) => {
    const match = /(\d[\d.,]*)\s*[–-]\s*(\d[\d.,]*)/.exec(value ?? '');
    if (!match) return { min: '', max: '' };
    const toNumber = (s) => parseInt(s.replace(/[.,]/g, ''), 10);
    return { min: toNumber(match[1]) || '', max: toNumber(match[2]) || '' };
};
const initialBudget = parseBudget(props.quoteRequest.budget_range);
const budgetMinRef = ref(initialBudget.min);
const budgetMaxRef = ref(initialBudget.max);
watch([budgetMinRef, budgetMaxRef], () => {
    if (!budgetMinRef.value && !budgetMaxRef.value) {
        form.budget_range = '';
        return;
    }
    form.budget_range = `${budgetMinRef.value || '0'} – ${budgetMaxRef.value || '∞'} lei`;
});

const togglePreference = (pref) => {
    const index = form.preferences.indexOf(pref);
    if (index === -1) form.preferences.push(pref);
    else form.preferences.splice(index, 1);
};

const openEdit = () => {
    Object.assign(form, formFieldsFrom(props.quoteRequest));
    form.clearErrors();
    const budget = parseBudget(props.quoteRequest.budget_range);
    budgetMinRef.value = budget.min;
    budgetMaxRef.value = budget.max;
    flexibleDate.value = !props.quoteRequest.event_date_iso;
    editing.value = true;
};

const closeEdit = () => {
    editing.value = false;
};

const submit = () => {
    form.put(route('quote-requests.update', props.quoteRequest.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
        },
    });
};

const labelClasses = 'mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft';
const fieldClasses = 'w-full rounded-xl border border-ivt-line bg-white px-4 py-3.5 text-[14.5px] text-ivt-ink outline-none transition-colors duration-150 focus:border-ivt-blue';
const minDate = new Date(Date.now() + 86400000);
</script>

<template>
    <Head :title="quoteRequest.title" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- Service tabs: always on top; on phones they stay under the app bar while scrolling. -->
            <div v-if="pkg.length" class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 py-2.5 backdrop-blur-xl sm:px-6 lg:top-24 lg:px-8">
                <div class="mx-auto max-w-[1600px]">
                    <div class="scroll-row !gap-2 !pb-0" role="tablist">
                        <Link
                            v-for="service in services"
                            :key="service.id"
                            :href="route('quote-requests.show', service.id)"
                            role="tab"
                            :aria-selected="service.id === quoteRequest.id"
                            class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-2 text-[13.5px] font-semibold transition-colors"
                            :class="service.id === quoteRequest.id ? 'bg-primary text-white shadow-glow-primary' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'"
                        >{{ service.category }}</Link>
                    </div>
                </div>
            </div>

            <!-- Phones: plain title header, like the other account screens. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl px-1">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-[12px] font-bold text-primary ring-1 ring-primary/20">
                            <span class="relative flex h-2 w-2">
                                <span v-if="quoteRequest.status === 'open'" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success-500 opacity-60" />
                                <span class="relative h-2 w-2 rounded-full" :class="quoteRequest.status === 'open' ? 'bg-success-500' : quoteRequest.status === 'pending_review' ? 'bg-warning-500' : 'bg-ivt-ink-faint'" />
                            </span>
                            {{ statusMeta.label }}
                        </span>
                        <span class="text-[12px] text-ivt-ink-faint">{{ requestCode }}</span>
                    </div>
                    <h1 class="mt-3 break-words font-display text-[28px] !font-extrabold leading-[1.1] tracking-tight text-ivt-ink">{{ quoteRequest.title }}</h1>
                    <p class="mt-1.5 text-[14px] leading-relaxed text-ivt-ink-soft">{{ statusDescription }}</p>

                    <dl v-if="!editing" class="mt-4 grid grid-cols-3 gap-2">
                        <div v-for="(tile, tileIndex) in tiles" :key="tile.label" class="flex min-w-0 flex-col-reverse rounded-2xl px-3 py-2.5" :class="tileIndex === 0 ? 'bg-gradient-to-br from-primary to-primary-bright text-white' : 'bg-white ring-1 ring-primary/15'">
                            <dt class="truncate text-[11px]" :class="tileIndex === 0 ? 'text-white/80' : 'text-ivt-ink-faint'">{{ tile.label }}</dt>
                            <dd class="truncate font-display text-[20px] font-bold" :class="tileIndex === 0 ? 'text-white' : 'text-ivt-ink'">{{ tile.value }}</dd>
                        </div>
                    </dl>
                    <button v-else type="button" class="pressable mt-4 flex h-12 w-full items-center justify-center rounded-2xl bg-ivt-paper-2 text-sm font-bold text-ivt-ink" @click="closeEdit">Renunță la editare</button>
                </div>
            </header>

            <!-- Phones: offers and details as two tabs. -->
            <section v-if="!editing" class="px-3 pb-8 pt-4 sm:px-6 lg:hidden">
                <div class="grid grid-cols-2 gap-1 rounded-full bg-primary/[0.08] p-1" role="tablist">
                    <button
                        v-for="tab in [{ key: 'offers', label: `Oferte (${offers.length})` }, { key: 'details', label: 'Detalii' }]"
                        :key="tab.key"
                        type="button"
                        role="tab"
                        :aria-selected="mobileTab === tab.key"
                        class="rounded-full py-2.5 text-[14px] font-semibold transition-colors"
                        :class="mobileTab === tab.key ? 'bg-white text-primary ring-1 ring-primary/20' : 'text-ivt-ink-soft'"
                        @click="mobileTab = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <div v-if="mobileTab === 'offers'" ref="phoneOffers" class="mt-4 scroll-mt-24">
                    <Link v-if="offers.length > 1" :href="route('quote-requests.compare', quoteRequest.id)" class="mb-3 pressable flex items-center justify-between gap-3 rounded-2xl bg-gradient-to-r from-primary/[0.14] via-primary/[0.07] to-white px-4 py-3.5 text-[14px] font-bold text-primary ring-1 ring-primary/25"><span class="flex items-center gap-2"><IconScale class="h-5 w-5" />Compară cele {{ offers.length }} oferte</span><IconCaretRight class="h-4 w-4" /></Link>
                    <div v-if="!offers.length" class="rounded-[28px] px-6 py-10 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-ivt-paper-2 text-ivt-ink-soft"><IconChats class="h-7 w-7" /></span>
                        <p class="mt-4 font-display text-[19px] font-bold text-ivt-ink">Nicio ofertă încă</p>
                        <p class="mt-1.5 text-[13.5px] text-ivt-ink-soft">Te anunțăm imediat ce un furnizor răspunde.</p>
                    </div>

                    <ul v-else class="space-y-3">
                        <li v-for="offer in offers" :key="offer.id" class="overflow-hidden rounded-[28px] bg-white ring-1" :class="offer.status === 'accepted' ? 'bg-gradient-to-b from-primary/[0.08] to-white ring-2 ring-primary' : 'ring-primary/15'">
                            <div class="p-4">
                                <div class="flex items-center gap-3">
                                    <Link :href="route('providers.show', offer.provider.slug)" class="flex min-w-0 flex-1 items-center gap-3">
                                        <span class="flex h-12 w-12 flex-none items-center justify-center overflow-hidden rounded-full bg-brand text-[17px] font-bold text-white">
                                            <img v-if="offer.provider.logo_url" :src="offer.provider.logo_url" alt="" class="h-full w-full object-cover" />
                                            <span v-else>{{ offer.provider.company_name[0] }}</span>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-[15px] font-bold text-ivt-ink">{{ offer.provider.company_name }}</span>
                                            <span v-if="offer.listing" class="block truncate text-[12.5px] text-ivt-ink-faint">{{ offer.listing.title }}</span>
                                        </span>
                                    </Link>
                                    <span class="inline-flex flex-none items-center gap-1 rounded-full px-2.5 py-1 text-[12px] font-semibold" :class="offerStatusMeta[offer.status].class">
                                        <component :is="offerStatusMeta[offer.status].icon" class="h-3.5 w-3.5" /> {{ offerStatusMeta[offer.status].label }}
                                    </span>
                                </div>

                                <div class="mt-3 rounded-[20px] bg-gradient-to-br from-primary/[0.14] via-primary/[0.07] to-primary/[0.02] px-4 py-3 ring-1 ring-primary/15">
                                    <p class="font-display text-[30px] !font-extrabold leading-none text-primary">{{ offer.price.toLocaleString('ro-RO') }} lei</p>
                                    <p class="mt-1.5 text-[12px] text-ivt-ink-soft">Valabilă până la {{ offer.valid_until }}</p>
                                </div>

                                <OfferProposal :offer="offer" />

                                <ul v-if="offer.includes.length" class="mt-3 space-y-1.5">
                                    <li v-for="line in offer.includes" :key="line" class="flex items-start gap-2 text-[13.5px] text-ivt-ink-soft">
                                        <IconCheck class="mt-0.5 h-4 w-4 flex-none text-primary" /> {{ line }}
                                    </li>
                                </ul>
                                <p v-if="offer.message" class="mt-3 whitespace-pre-line break-words rounded-[20px] rounded-tl-md bg-primary/[0.05] px-4 py-3 text-[13.5px] leading-relaxed text-ivt-ink">{{ offer.message }}</p>
                                <p v-if="offer.decline_reason" class="mt-3 text-[13px] text-ivt-ink-faint">Motivul tău: {{ offer.decline_reason }}</p>

                                <div v-if="isWaiting(offer)" class="mt-4 flex gap-2">
                                    <button type="button" :disabled="busyOfferId === offer.id || hasAcceptedOffer" class="pressable flex h-12 flex-none items-center justify-center rounded-2xl px-5 text-[14px] font-semibold text-ivt-ink-soft ring-1 ring-ivt-line disabled:opacity-50" @click="offerToDecline = offer">Refuză</button>
                                    <button type="button" :disabled="busyOfferId === offer.id || hasAcceptedOffer" class="btn-brand pressable flex h-12 flex-1 items-center justify-center gap-2 rounded-2xl text-[14px] font-bold disabled:opacity-50" @click="acceptOffer(offer)">
                                        <IconCircleNotch v-if="busyOfferId === offer.id" class="h-4 w-4 animate-spin" />
                                        <IconCheck v-else class="h-4 w-4" />
                                        Acceptă oferta
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div v-else class="mt-4 space-y-3">
                    <RequestDetails :quote-request="quoteRequest" :services="services" :event-type-label="eventTypeLabel ?? ''" headline />

                    <button v-if="canEdit" type="button" class="btn-brand pressable flex h-12 w-full items-center justify-center rounded-2xl text-[14px] font-bold" @click="openEdit">Editează cererea</button>
                    <Link :href="route('quote-requests.create')" class="pressable flex h-12 w-full items-center justify-center rounded-2xl text-[14px] font-semibold text-ivt-ink ring-1 ring-ivt-line">Publică o cerere similară</Link>
                </div>
            </section>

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

                <div class="relative mx-auto max-w-[1600px] px-6 pb-1 lg:px-8 lg:pb-2">
                    <nav class="flex flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                        <Link href="/" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <Link :href="route('profile.show')" class="transition-colors hover:text-primary">Contul meu</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <Link :href="route('quote-requests.index')" class="transition-colors hover:text-primary">Cererile mele</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="max-w-[16rem] truncate text-ivt-ink-soft">{{ quoteRequest.title }}</span>
                    </nav>

                    <div class="mt-3 grid gap-8 lg:grid-cols-[1.15fr_0.85fr] lg:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-primary shadow-sm backdrop-blur">
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span v-if="quoteRequest.status === 'open'" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-primary opacity-60" />
                                        <span class="relative h-1.5 w-1.5 rounded-full bg-primary" />
                                    </span>
                                    {{ statusMeta.label }}
                                </p>
                                <span class="text-[12px] text-ivt-ink-faint">{{ requestCode }}</span>
                            </div>

                            <div class="mt-3 flex items-start gap-3">
                                <span class="hidden h-11 w-11 flex-none items-center justify-center rounded-xl bg-brand text-white shadow-glow-primary sm:flex">
                                    <component :is="categoryIcon(quoteRequest.category_slug)" class="h-[22px] w-[22px]" stroke-width="1.5" />
                                </span>
                                <h1 class="max-w-xl text-balance font-display text-[30px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[34px]">
                                    {{ quoteRequest.title }}
                                </h1>
                            </div>
                            <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">{{ statusDescription }}</p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-medium text-ivt-ink-soft">
                                    <IconTag class="h-3.5 w-3.5 text-ivt-blue" /> {{ quoteRequest.category }}
                                </span>
                                <span v-if="quoteRequest.city" class="inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-medium text-ivt-ink-soft">
                                    <IconMapPin class="h-3.5 w-3.5 text-ivt-blue" /> {{ quoteRequest.city }}
                                </span>
                                <span v-if="quoteRequest.event_date" class="inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-medium text-ivt-ink-soft">
                                    <IconCalendarBlank class="h-3.5 w-3.5 text-ivt-blue" /> {{ quoteRequest.event_date }}
                                </span>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                <button
                                    v-if="canEdit && !editing"
                                    type="button"
                                    @click="openEdit"
                                    class="btn-brand rounded-2xl px-5 py-3 text-sm font-bold"
                                >
                                    Editează cererea
                                </button>
                                <span v-else-if="!editing" title="Cererea este închisă" class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-2xl border border-ivt-line px-5 py-3 text-sm font-semibold text-ivt-ink-faint">
                                    Editează cererea <IconLock class="h-3.5 w-3.5" />
                                </span>
                                <span v-if="!editing" title="În curând" class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-2xl border border-ivt-line px-5 py-3 text-sm font-semibold text-ivt-ink-faint">
                                    Închide cererea <IconLock class="h-3.5 w-3.5" />
                                </span>
                                <Link v-if="!editing" :href="route('quote-requests.index')" class="inline-flex items-center rounded-2xl border border-ivt-line bg-white px-5 py-3 text-sm font-semibold text-ivt-ink transition-colors hover:border-ivt-blue hover:text-primary">
                                    ← Toate cererile
                                </Link>
                                <button v-else type="button" @click="closeEdit" class="inline-flex items-center rounded-2xl border border-ivt-line bg-white px-5 py-3 text-sm font-semibold text-ivt-ink transition-colors hover:border-ivt-blue hover:text-primary">
                                    ← Renunță la editare
                                </button>
                            </div>
                        </div>

                        <!-- Stats panel -->
                        <div class="rounded-[28px] bg-gradient-to-br from-primary/[0.12] via-primary/[0.05] to-white p-5 ring-1 ring-primary/25">
                            <div class="flex items-center gap-6">
                                <div class="relative flex h-20 w-20 flex-none flex-col items-center justify-center rounded-full border-[3px] border-primary/60 text-ivt-ink">
                                    <span class="font-display text-[26px] leading-none tabular-nums">{{ quoteRequest.status === 'pending_review' ? '—' : offers.length }}</span>
                                    <span class="mt-0.5 text-[9px] font-bold uppercase tracking-[0.12em] text-ivt-ink-faint">{{ offers.length === 1 ? 'ofertă' : 'oferte' }}</span>
                                </div>
                                <div>
                                    <p class="font-display text-[18px] leading-tight text-ivt-ink">
                                        <template v-if="hasAcceptedOffer">Ai ales un furnizor</template>
                                        <template v-else-if="quoteRequest.status === 'pending_review'">În verificare</template>
                                        <template v-else-if="offers.length">{{ offers.length }} {{ offers.length === 1 ? 'ofertă primită' : 'oferte primite' }}</template>
                                        <template v-else>Așteptăm oferte</template>
                                    </p>
                                    <p class="mt-1 text-[13px] leading-relaxed text-ivt-ink-soft">
                                        <template v-if="hasAcceptedOffer">oferta acceptată e mai jos, cu datele de contact.</template>
                                        <template v-else-if="quoteRequest.status === 'pending_review'">ofertele apar după aprobarea cererii.</template>
                                        <template v-else-if="offers.length">compară-le și acceptă-o pe cea potrivită.</template>
                                        <template v-else>furnizorii potriviți au fost anunțați.</template>
                                    </p>
                                    <a v-if="offers.length" href="#oferte" class="mt-2 inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-primary hover:underline">Vezi ofertele ↓</a>
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-3 gap-2">
                                <div class="rounded-2xl bg-white p-3 ring-1 ring-primary/15">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ivt-ink-faint">Până la eveniment</p>
                                    <p class="mt-1.5 font-display text-[20px] leading-none tabular-nums text-ivt-ink">{{ daysLeft !== null ? `${daysLeft} zile` : '—' }}</p>
                                </div>
                                <div class="rounded-2xl bg-white p-3 ring-1 ring-primary/15">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ivt-ink-faint">Buget</p>
                                    <p class="mt-1.5 truncate font-display text-[16px] leading-tight text-ivt-ink">{{ quoteRequest.budget_range || '—' }}</p>
                                </div>
                                <div class="rounded-2xl bg-white p-3 ring-1 ring-primary/15">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ivt-ink-faint">Invitați</p>
                                    <p class="mt-1.5 truncate font-display text-[16px] leading-tight text-ivt-ink">{{ quoteRequest.guest_count || '—' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </section>

            <!-- Read-only view -->
            <section v-if="!editing" class="hidden py-6 lg:block">
                <div class="mx-auto grid max-w-[1600px] grid-cols-1 gap-7 px-6 lg:grid-cols-[1fr_300px] lg:px-8">

                    <div class="min-w-0">
                        <!-- Details -->
                        <div class="mb-8">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-display text-[21px] font-medium text-ivt-ink">Detaliile cererii</h2>
                                <span class="text-[13px] text-ivt-ink-faint">Publicată pe {{ quoteRequest.created_at }}</span>
                            </div>
                            <RequestDetails :quote-request="quoteRequest" :services="services" :event-type-label="eventTypeLabel ?? ''" />
                        </div>

                        <!-- Offers -->
                        <div id="oferte" class="scroll-mt-28 lg:scroll-mt-36">
                            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-display text-[21px] font-medium text-ivt-ink">Oferte primite</h2>
                                <span class="text-[13px] text-ivt-ink-faint">{{ quoteRequest.offers_count }} furnizori au răspuns</span>
                            </div>

                            <Link v-if="offers.length > 1" :href="route('quote-requests.compare', quoteRequest.id)" class="mb-4 pressable flex items-center justify-between gap-3 rounded-2xl bg-gradient-to-r from-primary/[0.14] via-primary/[0.07] to-white px-4 py-3.5 text-[14px] font-bold text-primary ring-1 ring-primary/25"><span class="flex items-center gap-2"><IconScale class="h-5 w-5" />Compară cele {{ offers.length }} oferte</span><IconCaretRight class="h-4 w-4" /></Link>
                            <div v-if="!offers.length" class="rounded-[28px] px-5 py-12 text-center">
                                <IconChats class="mx-auto h-7 w-7 text-ivt-ink-faint" />
                                <p class="mt-3 font-display text-lg text-ivt-ink">Nicio ofertă primită încă</p>
                                <p class="mt-1.5 text-[13.5px] text-ivt-ink-faint">Te vom notifica imediat ce un furnizor răspunde la cererea ta.</p>
                            </div>

                            <ul v-else class="space-y-4">
                                <li
                                    v-for="offer in offers"
                                    :key="offer.id"
                                    class="rounded-[28px] bg-white p-5 ring-1"
                                    :class="offer.status === 'accepted' ? 'bg-gradient-to-b from-primary/[0.08] to-white ring-2 ring-primary' : 'ring-primary/15'"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <Link :href="route('providers.show', offer.provider.slug)" class="flex min-w-0 items-center gap-3 group">
                                            <span class="flex h-11 w-11 flex-none items-center justify-center overflow-hidden rounded-full bg-ivt-paper-2 text-sm font-semibold text-ivt-ink">
                                                <img v-if="offer.provider.logo_url" :src="offer.provider.logo_url" :alt="offer.provider.company_name" class="h-full w-full object-cover" />
                                                <span v-else>{{ offer.provider.company_name[0] }}</span>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold text-ivt-ink group-hover:text-primary">{{ offer.provider.company_name }}</span>
                                                <span v-if="offer.listing" class="block truncate text-xs text-ivt-ink-faint">{{ offer.listing.title }}</span>
                                            </span>
                                        </Link>
                                        <span class="inline-flex flex-none items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold" :class="offerStatusMeta[offer.status].class">
                                            <component :is="offerStatusMeta[offer.status].icon" class="h-3.5 w-3.5" /> {{ offerStatusMeta[offer.status].label }}
                                        </span>
                                    </div>

                                    <div class="mt-4 flex flex-wrap items-baseline gap-x-4 gap-y-1 rounded-[20px] bg-gradient-to-br from-primary/[0.14] via-primary/[0.07] to-primary/[0.02] px-4 py-3 ring-1 ring-primary/15">
                                        <span class="font-display text-[26px] !font-extrabold text-primary">{{ offer.price.toLocaleString('ro-RO') }} lei</span>
                                        <span class="text-xs text-ivt-ink-soft">valabilă până la {{ offer.valid_until }}</span>
                                    </div>

                                    <OfferProposal :offer="offer" />

                                    <ul v-if="offer.includes.length" class="mt-3 space-y-1.5">
                                        <li v-for="line in offer.includes" :key="line" class="flex items-start gap-1.5 text-sm text-ivt-ink-soft">
                                            <IconCheck class="mt-0.5 h-3.5 w-3.5 flex-none text-primary" /> {{ line }}
                                        </li>
                                    </ul>

                                    <p v-if="offer.message" class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ivt-ink-soft">{{ offer.message }}</p>
                                    <p v-if="offer.decline_reason" class="mt-3 text-sm text-ivt-ink-faint">Motivul tău: {{ offer.decline_reason }}</p>

                                    <div v-if="offer.status === 'sent' || offer.status === 'viewed'" class="mt-5 flex flex-wrap gap-2.5">
                                        <button
                                            type="button"
                                            :disabled="busyOfferId === offer.id || hasAcceptedOffer"
                                            @click="acceptOffer(offer)"
                                            class="btn-brand pressable inline-flex items-center gap-1.5 rounded-full px-5 py-2.5 text-[13px] font-bold disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <IconCheck class="h-4 w-4" /> Acceptă oferta
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="busyOfferId === offer.id || hasAcceptedOffer"
                                            @click="offerToDecline = offer"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-ivt-line px-5 py-2 text-[13px] font-semibold text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            Refuză
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <aside class="flex flex-col gap-4 lg:sticky lg:top-32 lg:self-start">
                        <div class="rounded-[28px] bg-gradient-to-br from-primary to-primary-bright p-[22px] text-white">
                            <h4 class="text-[12px] font-bold uppercase tracking-wider text-white/80">Status cerere</h4>
                            <p class="mt-2 text-[13px] leading-snug text-white/90">{{ statusDescription }}</p>
                            <div v-if="daysLeft !== null" class="mt-3 font-display text-[30px] !font-extrabold text-white">
                                {{ daysLeft }} zile
                                <span class="block font-invita text-xs font-normal text-white/80">rămase până la eveniment</span>
                            </div>
                        </div>

                        <div class="rounded-[28px] bg-white p-[22px] ring-1 ring-primary/15">
                            <h4 class="flex items-center gap-2 text-[13px] font-bold uppercase tracking-wide text-ivt-ink"><span class="h-4 w-1 rounded-full bg-primary" />Statistici</h4>
                            <div class="flex justify-between border-b border-ivt-line py-2.5 text-[13.5px]">
                                <span class="text-ivt-ink-faint">Oferte primite</span>
                                <span class="font-semibold text-ivt-ink">{{ quoteRequest.offers_count }}</span>
                            </div>
                            <div class="flex justify-between py-2.5 text-[13.5px]">
                                <span class="text-ivt-ink-faint">Publicată</span>
                                <span class="font-semibold text-ivt-ink">{{ quoteRequest.created_at }}</span>
                            </div>
                        </div>

                        <div class="rounded-[28px] bg-white p-[22px] ring-1 ring-primary/15">
                            <h4 class="flex items-center gap-2 text-[13px] font-bold uppercase tracking-wide text-ivt-ink"><span class="h-4 w-1 rounded-full bg-primary" />Acțiuni</h4>
                            <div class="mt-3.5 flex flex-col gap-2">
                                <button
                                    v-if="canEdit"
                                    type="button"
                                    @click="openEdit"
                                    class="w-full rounded-full bg-primary/[0.08] px-4 py-2.5 text-center text-[13px] font-semibold text-primary ring-1 ring-primary/15 transition-colors hover:bg-primary/15"
                                >
                                    Editează cererea
                                </button>
                                <span v-else title="Cererea este închisă" class="flex w-full cursor-not-allowed items-center justify-center gap-1.5 rounded-full border border-ivt-line px-4 py-2 text-[13px] font-semibold text-ivt-ink-faint">
                                    Editează cererea <IconLock class="h-3.5 w-3.5" />
                                </span>
                                <Link :href="route('quote-requests.create')" class="w-full rounded-full bg-primary/[0.08] px-4 py-2.5 text-center text-[13px] font-semibold text-primary ring-1 ring-primary/15 transition-colors hover:bg-primary/15">
                                    Publică o cerere similară
                                </Link>
                                <span title="În curând" class="flex w-full cursor-not-allowed items-center justify-center gap-1.5 rounded-full bg-primary/10 px-4 py-2 text-[13px] font-semibold text-primary/50">
                                    Închide cererea <IconLock class="h-3.5 w-3.5" />
                                </span>
                            </div>
                        </div>
                    </aside>

                </div>
            </section>

            <!-- Inline edit form -->
            <section v-else class="pt-4 lg:pt-11">
                <div class="mx-auto max-w-[1600px] px-3 sm:px-6 lg:px-8">
                    <div class="mb-4 lg:mb-8 flex items-start gap-3 rounded-2xl border border-ivt-blue/35 bg-ivt-accent-soft p-4">
                        <span class="flex h-[26px] w-[26px] flex-none items-center justify-center rounded-full bg-ivt-blue text-white">
                            <IconWarning class="h-3.5 w-3.5" />
                        </span>
                        <p class="text-[13.5px] leading-relaxed text-ivt-ink-soft"><b class="text-ivt-ink">Atenție la modificările majore.</b> {{ noticeText }}</p>
                    </div>
                </div>

                <form novalidate @submit.prevent="submit" class="mx-auto max-w-[1600px] px-3 sm:px-6 lg:px-8">

                    <!-- SECTION 1 -->
                    <div class="mb-4 rounded-[28px] border border-ivt-line bg-white p-4 shadow-ivt-soft sm:p-8 lg:mb-6 lg:rounded-[20px] lg:shadow-none">
                        <div class="mb-[22px] flex items-center gap-3 border-b border-ivt-line pb-[18px]">
                            <span class="flex h-[26px] w-[26px] flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-xs font-bold text-ivt-ink-soft">1</span>
                            <h2 class="font-display text-[19px] font-medium text-ivt-ink">Ce serviciu cauți</h2>
                        </div>

                        <div v-if="!quoteRequest.direct_to" class="mb-[22px]">
                            <label :class="labelClasses">Categorie</label>
                            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                                <label v-for="category in categories" :key="category.id" class="relative cursor-pointer">
                                    <input v-model="form.category_id" type="radio" name="category" :value="category.id" class="peer sr-only" />
                                    <span class="flex flex-col items-center gap-2 rounded-xl border border-ivt-line px-2.5 py-4 text-center transition-all duration-150 peer-checked:-translate-y-0.5 peer-checked:border-ivt-blue peer-checked:bg-ivt-paper-2">
                                        <component :is="categoryIcon(category.slug)" class="h-[22px] w-[22px] text-primary" stroke-width="1.4" />
                                        <span class="text-[12.5px] font-semibold text-ivt-ink">{{ category.name }}</span>
                                    </span>
                                </label>
                            </div>
                            <p v-if="form.errors.category_id" class="mt-1.5 text-xs text-primary">{{ form.errors.category_id }}</p>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses" for="reqTitle">Titlul cererii</label>
                            <input id="reqTitle" v-model="form.title" type="text" maxlength="150" required :class="fieldClasses" />
                            <p v-if="form.errors.title" class="mt-1.5 text-xs text-primary">{{ form.errors.title }}</p>
                        </div>

                        <div>
                            <label :class="labelClasses" for="reqDesc">Descriere</label>
                            <RichTextEditor id="reqDesc" v-model="form.message" compact />
                            <p v-if="form.errors.message" class="mt-1.5 text-xs text-primary">{{ form.errors.message }}</p>
                        </div>
                    </div>

                    <!-- SECTION 2 -->
                    <div class="mb-4 rounded-[28px] border border-ivt-line bg-white p-4 shadow-ivt-soft sm:p-8 lg:mb-6 lg:rounded-[20px] lg:shadow-none">
                        <div class="mb-[22px] flex items-center gap-3 border-b border-ivt-line pb-[18px]">
                            <span class="flex h-[26px] w-[26px] flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-xs font-bold text-ivt-ink-soft">2</span>
                            <h2 class="font-display text-[19px] font-medium text-ivt-ink">Despre eveniment</h2>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses">Tip eveniment</label>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <label v-for="type in props.eventTypes" :key="type.value" class="relative cursor-pointer">
                                    <input v-model="form.event_type" type="radio" name="eventType" :value="type.value" class="peer sr-only" />
                                    <span class="flex flex-col gap-1.5 rounded-2xl border border-ivt-line p-4 transition-all duration-150 peer-checked:-translate-y-0.5 peer-checked:border-ivt-blue peer-checked:bg-ivt-paper-2">
                                        <b class="text-[13.5px] font-semibold text-ivt-ink">{{ type.label }}</b>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses">Locația evenimentului</label>
                            <CountyLocalitySelect
                                v-model:county-id="form.county_id"
                                v-model:locality-id="form.locality_id"
                                :counties="counties"
                                :county-error="form.errors.county_id"
                                :locality-error="form.errors.locality_id"
                            />
                        </div>

                        <div class="mb-[22px] grid gap-[18px] sm:grid-cols-2">
                            <div>
                                <label :class="labelClasses" for="guestCount">Număr aproximativ de invitați</label>
                                <ModalSelect
                                    id="guestCount"
                                    v-model="form.guest_count"
                                    :options="guestCountOptions"
                                    title="Număr aproximativ de invitați"
                                    placeholder="Nespecificat"
                                    clear-label="Nespecificat"
                                    :button-class="fieldClasses"
                                />
                            </div>
                        </div>

                        <div>
                            <label :class="labelClasses" for="reqDate">Data evenimentului</label>
                            <DatePickerModal
                                id="reqDate"
                                v-model="form.event_date"
                                title="Data evenimentului"
                                placeholder="Selectează data"
                                :min-date="minDate"
                                :disabled="flexibleDate"
                                :button-class="fieldClasses"
                            />
                            <p v-if="form.errors.event_date" class="mt-1.5 text-xs text-primary">{{ form.errors.event_date }}</p>
                            <label class="mt-3 flex items-center gap-2.5 text-[13.5px] text-ivt-ink-soft">
                                <input v-model="flexibleDate" type="checkbox" class="h-[15px] w-[15px] rounded border-ivt-line text-primary focus:ring-primary/30" />
                                Data este flexibilă / încă nu am stabilit-o
                            </label>
                        </div>
                    </div>

                    <!-- SECTION 3 -->
                    <div class="mb-4 rounded-[28px] border border-ivt-line bg-white p-4 shadow-ivt-soft sm:p-8 lg:mb-6 lg:rounded-[20px] lg:shadow-none">
                        <div class="mb-[22px] flex items-center gap-3 border-b border-ivt-line pb-[18px]">
                            <span class="flex h-[26px] w-[26px] flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-xs font-bold text-ivt-ink-soft">3</span>
                            <h2 class="font-display text-[19px] font-medium text-ivt-ink">Buget & preferințe</h2>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses">Buget estimat (lei)</label>
                            <div class="flex max-w-[420px] items-center gap-3">
                                <input v-model.number="budgetMinRef" type="number" min="0" placeholder="Minim" :class="fieldClasses" />
                                <span class="text-[13px] text-ivt-ink-faint">–</span>
                                <input v-model.number="budgetMaxRef" type="number" min="0" placeholder="Maxim" :class="fieldClasses" />
                            </div>
                        </div>

                        <div>
                            <label :class="labelClasses">Ce este important pentru tine?</label>
                            <div class="flex flex-col gap-2.5">
                                <label v-for="pref in preferenceOptions" :key="pref.value" class="relative cursor-pointer">
                                    <input type="checkbox" :checked="form.preferences.includes(pref.value)" class="peer sr-only" @change="togglePreference(pref.value)" />
                                    <span class="flex items-center gap-3.5 rounded-xl border border-ivt-line px-4 py-3.5 transition-colors duration-150 peer-checked:border-ivt-blue peer-checked:bg-ivt-paper-2">
                                        <span
                                            class="flex h-5 w-5 flex-none items-center justify-center rounded-md border border-ivt-line text-transparent transition-colors duration-150 max-lg:order-last max-lg:ml-auto max-lg:h-6 max-lg:w-6 max-lg:rounded-full max-lg:border-2"
                                            :class="{ '!border-primary bg-primary !text-white': form.preferences.includes(pref.value) }"
                                        >
                                            <IconCheck class="h-3.5 w-3.5" />
                                        </span>
                                        <span>
                                            <span class="block text-sm font-semibold text-ivt-ink">{{ pref.value }}</span>
                                            <span class="block text-xs text-ivt-ink-faint">{{ pref.desc }}</span>
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 4 -->
                    <div class="mb-4 rounded-[28px] border border-ivt-line bg-white p-4 shadow-ivt-soft sm:p-8 lg:mb-6 lg:rounded-[20px] lg:shadow-none">
                        <div class="mb-[22px] flex items-center gap-3 border-b border-ivt-line pb-[18px]">
                            <span class="flex h-[26px] w-[26px] flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-xs font-bold text-ivt-ink-soft">4</span>
                            <h2 class="font-display text-[19px] font-medium text-ivt-ink">Informații de contact</h2>
                        </div>

                        <div class="mb-[22px] grid gap-[18px] sm:grid-cols-2">
                            <div>
                                <label :class="labelClasses" for="contactName">Nume complet</label>
                                <input id="contactName" v-model="form.name" type="text" required :class="fieldClasses" />
                                <p v-if="form.errors.name" class="mt-1.5 text-xs text-primary">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label :class="labelClasses" for="contactPhone">Telefon</label>
                                <input id="contactPhone" v-model="form.phone" type="tel" required :class="fieldClasses" />
                                <p v-if="form.errors.phone" class="mt-1.5 text-xs text-primary">{{ form.errors.phone }}</p>
                            </div>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses" for="contactEmail">Email</label>
                            <input id="contactEmail" v-model="form.email" type="email" required :class="fieldClasses" />
                            <p v-if="form.errors.email" class="mt-1.5 text-xs text-primary">{{ form.errors.email }}</p>
                        </div>

                        <div class="mb-[22px]">
                            <label :class="labelClasses">Metodă preferată de contact</label>
                            <div class="flex flex-wrap gap-2.5">
                                <label v-for="method in contactMethods" :key="method.value" class="relative cursor-pointer">
                                    <input v-model="form.contact_method" type="radio" name="method" :value="method.value" class="peer sr-only" />
                                    <span class="flex items-center gap-2 rounded-full border border-ivt-line px-5 py-2.5 text-[13.5px] font-semibold text-ivt-ink-soft transition-all duration-150 peer-checked:border-ivt-ink peer-checked:bg-ivt-ink peer-checked:text-white">
                                        <component :is="method.icon" class="h-4 w-4" />
                                        {{ method.value }}
                                    </span>
                                </label>
                            </div>
                        </div>

                        <label class="flex items-center gap-2.5 text-[13.5px] text-ivt-ink-soft">
                            <input v-model="form.platform_only" type="checkbox" class="h-[15px] w-[15px] rounded border-ivt-line text-primary focus:ring-primary/30" />
                            Prefer să primesc ofertele doar prin mesaje în platformă, nu direct pe telefon
                        </label>
                    </div>

                    <!-- SAVE BAR -->
                    <div class="sticky bottom-[var(--tabbar-h)] mt-2 flex flex-wrap items-center justify-between gap-3 bg-gradient-to-t from-ivt-paper from-30% to-transparent py-[18px] pb-10">
                        <span class="text-[12.5px] text-ivt-ink-faint">Ultima modificare: {{ quoteRequest.updated_at }}</span>
                        <div class="ml-auto flex gap-2.5">
                            <button type="button" @click="closeEdit" class="rounded-full border border-ivt-line px-6 py-3 text-sm font-semibold text-ivt-ink transition-colors duration-150 hover:border-ivt-blue hover:text-primary">
                                Anulează
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-b from-primary-bright to-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-transform duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_rgba(90,24,214,0.35)] disabled:pointer-events-none disabled:opacity-45"
                            >
                                <IconCircleNotch v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Salvează modificările
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </main>

        <SiteFooter />

        <Modal :show="!!offerToDecline" max-width="md" @close="offerToDecline = null">
            <div class="p-6">
                <h3 class="font-display text-lg text-ivt-ink">Refuzi oferta de la {{ offerToDecline?.provider.company_name }}?</h3>
                <p class="mt-1.5 text-sm text-ivt-ink-soft">Poți spune pe scurt de ce, ca furnizorul să înțeleagă (opțional).</p>

                <textarea
                    v-model="declineReason"
                    rows="3"
                    placeholder="Ex: am ales altă ofertă, bugetul nu se potrivește..."
                    class="mt-4 w-full rounded-2xl border-ivt-line text-sm text-ivt-ink placeholder:text-ivt-ink-soft/50 focus:border-primary focus:ring-primary"
                ></textarea>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <button type="button" class="rounded-xl px-4 py-2 text-sm font-medium text-ivt-ink-soft transition-colors hover:bg-ivt-paper" @click="offerToDecline = null; declineReason = '';">
                        Renunță
                    </button>
                    <button
                        type="button"
                        :disabled="busyOfferId === offerToDecline?.id"
                        class="rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:brightness-110 hover:shadow-glow-blue disabled:cursor-not-allowed disabled:opacity-50"
                        @click="confirmDeclineOffer"
                    >
                        Refuză oferta
                    </button>
                </div>
            </div>
        </Modal>
    </div>
</template>
