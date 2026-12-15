<script setup>
import RichContent from '@/Components/RichContent.vue';
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    IconArrowLeft,
    IconMapPin,
    IconPhone,
    IconEnvelope,
    IconGlobe,
    IconChatCircle,
    IconStar,
    IconCreditCard,
    IconClock,
    IconCheckCircle,
    IconXCircle,
    IconShieldCheck,
    IconArrowsClockwise,
    IconArrowSquareOut,
    IconWarning,
    IconCalendarBlank,
    IconMegaphone,
    IconGauge,
    IconUser,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import ReasonModal from '@/Components/Admin/ReasonModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import SubscriptionDialogs from '@/Components/Admin/SubscriptionDialogs.vue';

const props = defineProps({
    provider: Object,
    listings: Array,
    listingCounts: Object,
    reviews: Array,
    invoices: Array,
    plans: Array,
});

const page = usePage();
const canManageSubscription = computed(() => page.props.auth.can.manageProviderSubscription);
const subscriptionTarget = ref(null);

const openSubscription = (action) => {
    subscriptionTarget.value = {
        action,
        providerId: props.provider.id,
        providerName: props.provider.company_name,
        subscription: props.provider.subscription,
    };
};

const processing = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showSuspendModal = ref(false);

const approve = () => {
    processing.value = true;
    router.post(route('administration.providers.approve', props.provider.id), {}, {
        preserveScroll: true,
        onSuccess: () => { showApproveModal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const reject = (reason) => {
    processing.value = true;
    router.post(route('administration.providers.reject', props.provider.id), { reason }, {
        preserveScroll: true,
        onSuccess: () => { showRejectModal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const suspend = (reason) => {
    processing.value = true;
    router.post(route('administration.providers.suspend', props.provider.id), { reason }, {
        preserveScroll: true,
        onSuccess: () => { showSuspendModal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const reactivate = () => {
    processing.value = true;
    router.post(route('administration.providers.reactivate', props.provider.id), {}, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; },
    });
};

// ANAF verification
const anafLoading = ref(false);
const anafResult = ref(null);
const anafError = ref(null);

const checkAnaf = async () => {
    anafLoading.value = true;
    anafError.value = null;
    anafResult.value = null;

    try {
        const { data } = await axios.post(route('administration.providers.anaf-lookup', props.provider.id));
        anafResult.value = data;
        // The lookup just persisted this on the server — reflected here too, without a reload.
        props.provider.anaf_verified_at = data.verified_at;
        props.provider.anaf_status = data.stare_inregistrare;
    } catch (error) {
        anafError.value = error.response?.data?.message ?? 'A apărut o eroare la verificarea CUI.';
    } finally {
        anafLoading.value = false;
    }
};

const matches = (a, b) => a && b && a.trim().toLowerCase() === b.trim().toLowerCase();

// History timeline
const history = computed(() => {
    const items = [
        { label: 'Înregistrat', date: props.provider.created_at, icon: IconCalendarBlank, tone: 'text-ivt-ink-soft bg-ivt-paper-2' },
    ];

    if (props.provider.approved_at) {
        items.push({ label: 'Aprobat', date: props.provider.approved_at, icon: IconCheckCircle, tone: 'text-success-600 bg-success-50' });
    }
    if (props.provider.rejected_at) {
        items.push({ label: 'Respins', date: props.provider.rejected_at, reason: props.provider.rejection_reason, icon: IconXCircle, tone: 'text-danger-600 bg-danger-50' });
    }
    if (props.provider.suspended_at) {
        items.push({ label: 'Suspendat', date: props.provider.suspended_at, reason: props.provider.suspension_reason, icon: IconWarning, tone: 'text-ivt-ink-soft bg-ivt-paper-2' });
    }

    return items;
});

const listingStatus = {
    draft: { label: 'Ciornă', classes: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    pending_review: { label: 'În verificare', classes: 'bg-warning-50 text-warning-600' },
    published: { label: 'Publicat', classes: 'bg-success-50 text-success-600' },
    rejected: { label: 'Respins', classes: 'bg-danger-50 text-danger-600' },
    archived: { label: 'Arhivat', classes: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

const card = 'rounded-2xl border border-ivt-line bg-white p-5 shadow-ivt-soft sm:p-6';

const initials = computed(() =>
    (props.provider.company_name ?? '')
        .split(/\s+/)
        .filter((word) => /^[\p{L}\p{N}]/u.test(word))
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('')
);

const location = computed(() =>
    [props.provider.address, props.provider.locality?.name, props.provider.county?.name].filter(Boolean).join(', ')
);

const stats = computed(() => [
    { label: 'Anunțuri', value: Object.values(props.listingCounts).reduce((sum, count) => sum + Number(count), 0), icon: IconMegaphone },
    { label: 'Rating mediu', value: props.provider.average_rating || '—', icon: IconStar },
    { label: 'Recenzii aprobate', value: props.provider.reviews_count, icon: IconChatCircle },
    { label: 'Profil completat', value: `${props.provider.profile_completion_score}%`, icon: IconGauge, progress: props.provider.profile_completion_score },
]);

const whatsappUrl = (number) => {
    const digits = number.replace(/\D/g, '');
    return `https://wa.me/${digits.startsWith('0') ? '4' + digits : digits}`;
};

const contacts = computed(() => {
    const { phone, email, whatsapp, website } = props.provider;

    return [
        { label: 'Telefon', value: phone, href: phone && `tel:${phone}`, icon: IconPhone },
        { label: 'Email', value: email, href: email && `mailto:${email}`, icon: IconEnvelope },
        { label: 'WhatsApp', value: whatsapp, href: whatsapp && whatsappUrl(whatsapp), icon: IconChatCircle, external: true },
        { label: 'Website', value: website, href: website, icon: IconGlobe, external: true },
    ];
});

// The reason shown at the top of the page while the provider is blocked.
const notice = computed(() => {
    const { status, rejection_reason, suspension_reason } = props.provider;

    if (status === 'rejected' && rejection_reason) {
        return { title: 'Motivul respingerii', text: rejection_reason, classes: 'border-danger-200 bg-danger-50 text-danger-700' };
    }
    if (status === 'suspended' && suspension_reason) {
        return { title: 'Motivul suspendării', text: suspension_reason, classes: 'border-warning-200 bg-warning-50 text-warning-700' };
    }

    return null;
});

const formatPrice = (listing) => {
    if (!listing.price_from) return '—';
    const to = listing.price_to && listing.price_to !== listing.price_from ? ` - ${listing.price_to}` : '';
    return `${listing.price_from}${to} ${listing.currency ?? 'RON'}`;
};
</script>

<template>
    <Head :title="provider.company_name" />
    <Layout :title="provider.company_name" :breadcrumbs="['Administrare', 'Furnizori', provider.company_name]">
        <div class="space-y-5">
            <Link
                :href="route('administration.providers.index')"
                class="group inline-flex items-center gap-1.5 text-[13px] font-semibold text-ivt-ink-soft hover:text-primary"
            >
                <IconArrowLeft class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" /> Înapoi la furnizori
            </Link>

            <!-- Hero -->
            <div class="overflow-hidden rounded-2xl border border-ivt-line bg-white shadow-ivt-soft">
                <img v-if="provider.cover_url" :src="provider.cover_url" alt="" class="h-28 w-full object-cover sm:h-36" />
                <div class="flex flex-col gap-4 px-5 pb-5 sm:px-6 lg:flex-row lg:items-end lg:justify-between" :class="!provider.cover_url && 'pt-5'">
                    <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:gap-4">
                        <span class="relative flex h-20 w-20 flex-none items-center justify-center overflow-hidden rounded-2xl bg-brand-soft text-2xl font-bold text-primary ring-4 ring-white" :class="provider.cover_url && '-mt-10'">
                            <img v-if="provider.logo_url" :src="provider.logo_url" alt="" class="h-full w-full object-cover" />
                            <template v-else>{{ initials }}</template>
                        </span>
                        <div class="min-w-0" :class="provider.cover_url && 'sm:pt-3'">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-xl text-ivt-ink">{{ provider.company_name }}</h2>
                                <StatusBadge :status="provider.status" />
                            </div>
                            <p class="mt-1 text-sm text-ivt-ink-soft">
                                CUI {{ provider.cui ?? '—' }}<template v-if="provider.reg_com"> · {{ provider.reg_com }}</template>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-if="provider.status === 'pending' || provider.status === 'rejected'"
                            type="button"
                            :disabled="processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary-bright disabled:opacity-50"
                            @click="showApproveModal = true"
                        >
                            <IconCheckCircle class="h-4 w-4" /> Aprobă
                        </button>
                        <button
                            v-if="provider.status === 'pending'"
                            type="button"
                            :disabled="processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-danger-50 px-5 py-2.5 text-sm font-semibold text-danger-600 transition-colors hover:bg-danger-100 disabled:opacity-50"
                            @click="showRejectModal = true"
                        >
                            <IconXCircle class="h-4 w-4" /> Respinge
                        </button>
                        <button
                            v-if="provider.status === 'active'"
                            type="button"
                            :disabled="processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-danger-50 px-5 py-2.5 text-sm font-semibold text-danger-600 transition-colors hover:bg-danger-100 disabled:opacity-50"
                            @click="showSuspendModal = true"
                        >
                            <IconWarning class="h-4 w-4" /> Suspendă
                        </button>
                        <button
                            v-if="provider.status === 'suspended'"
                            type="button"
                            :disabled="processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary-bright disabled:opacity-50"
                            @click="reactivate"
                        >
                            <IconArrowsClockwise class="h-4 w-4" /> Reactivează
                        </button>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-px border-t border-ivt-line bg-ivt-paper-3 lg:grid-cols-4">
                    <div v-for="stat in stats" :key="stat.label" class="bg-white px-5 py-4">
                        <dt class="flex items-center gap-1.5 text-xs font-medium text-ivt-ink-soft">
                            <component :is="stat.icon" class="h-3.5 w-3.5 text-ivt-ink-faint" /> {{ stat.label }}
                        </dt>
                        <dd class="mt-1.5 text-xl font-bold tabular-nums text-ivt-ink">{{ stat.value }}</dd>
                        <div v-if="stat.progress !== undefined" class="mt-2 h-1.5 overflow-hidden rounded-full bg-ivt-paper-2">
                            <div class="h-full rounded-full bg-primary" :style="{ width: stat.progress + '%' }"></div>
                        </div>
                    </div>
                </dl>
            </div>

            <div v-if="notice" class="flex gap-3 rounded-2xl border px-5 py-4 text-sm" :class="notice.classes">
                <IconWarning class="mt-0.5 h-4 w-4 flex-none" />
                <div>
                    <p class="font-semibold">{{ notice.title }}</p>
                    <p class="mt-0.5">{{ notice.text }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <!-- Main column -->
                <div class="min-w-0 space-y-5 lg:col-span-2">
                    <div :class="card">
                        <h3 class="mb-3 text-sm font-semibold text-ivt-ink">Despre firmă</h3>
                        <RichContent v-if="provider.description_html" :html="provider.description_html" class="text-sm leading-relaxed text-ivt-ink-soft" />
                        <p v-else class="text-sm text-ivt-ink-faint">Fără descriere completată.</p>

                        <p class="mt-4 flex items-start gap-2 text-sm text-ivt-ink-soft">
                            <IconMapPin class="mt-0.5 h-4 w-4 flex-none text-ivt-ink-faint" /> {{ location || '—' }}
                        </p>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <component
                                :is="contact.href ? 'a' : 'div'"
                                v-for="contact in contacts"
                                :key="contact.label"
                                :href="contact.href || undefined"
                                :target="contact.href && contact.external ? '_blank' : undefined"
                                :rel="contact.external ? 'noopener noreferrer' : undefined"
                                class="group flex min-w-0 items-center gap-3 rounded-xl bg-ivt-paper-2 px-3.5 py-3"
                                :class="contact.href && 'transition-colors hover:bg-ivt-paper-3'"
                            >
                                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-white text-ivt-ink-faint group-hover:text-primary">
                                    <component :is="contact.icon" class="h-4 w-4" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">{{ contact.label }}</span>
                                    <span class="block truncate text-sm" :class="contact.value ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ contact.value || '—' }}</span>
                                </span>
                                <IconArrowSquareOut v-if="contact.href && contact.external" class="h-3.5 w-3.5 flex-none text-ivt-ink-faint group-hover:text-primary" />
                            </component>
                        </div>
                    </div>

                    <!-- ANAF verification -->
                    <div :class="card">
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-ivt-ink flex items-center gap-2">
                                <IconShieldCheck class="w-4 h-4 text-primary" /> Verificare CUI la ANAF
                            </h3>
                            <button
                                type="button"
                                :disabled="anafLoading || !provider.cui"
                                @click="checkAnaf"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-primary bg-ivt-paper-2 hover:bg-ivt-paper-3 transition-colors disabled:opacity-50"
                            >
                                <IconArrowsClockwise class="w-3.5 h-3.5" :class="{ 'animate-spin': anafLoading }" />
                                {{ anafLoading ? 'Se verifică...' : 'Verifică la ANAF' }}
                            </button>
                        </div>
                        <p class="text-xs text-ivt-ink-soft/70 mb-3">Compară datele introduse de furnizor cu cele oficiale de la ANAF.</p>

                        <p v-if="provider.anaf_verified_at" class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700">
                            <IconCheckCircle class="w-3.5 h-3.5" /> Verificat la ANAF pe {{ provider.anaf_verified_at }}
                            <span v-if="provider.anaf_status" class="font-normal text-success-700/80">· {{ provider.anaf_status }}</span>
                        </p>
                        <p v-else class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-xs font-semibold text-ivt-ink-soft">
                            <IconWarning class="w-3.5 h-3.5" /> Nu a fost verificat încă — badge-ul „Verificat” nu apare public
                        </p>

                        <p v-if="anafError" class="text-sm text-danger-600">{{ anafError }}</p>

                        <div v-if="anafResult" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm mt-2">
                            <div class="rounded-xl bg-ivt-paper-2 px-3 py-2.5">
                                <p class="text-[11px] uppercase tracking-wider text-ivt-ink-soft/60 mb-1">Denumire (ANAF)</p>
                                <p class="flex items-center gap-1.5 text-ivt-ink">
                                    {{ anafResult.denumire ?? '—' }}
                                    <IconCheckCircle v-if="matches(anafResult.denumire, provider.company_name)" class="w-3.5 h-3.5 text-success-500" />
                                    <IconWarning v-else class="w-3.5 h-3.5 text-warning-500" />
                                </p>
                            </div>
                            <div class="rounded-xl bg-ivt-paper-2 px-3 py-2.5">
                                <p class="text-[11px] uppercase tracking-wider text-ivt-ink-soft/60 mb-1">Nr. Reg. Com.</p>
                                <p class="text-ivt-ink">{{ anafResult.reg_com ?? '—' }}</p>
                            </div>
                            <div class="rounded-xl bg-ivt-paper-2 px-3 py-2.5">
                                <p class="text-[11px] uppercase tracking-wider text-ivt-ink-soft/60 mb-1">Stare înregistrare</p>
                                <p class="text-ivt-ink">{{ anafResult.stare_inregistrare ?? '—' }}</p>
                            </div>
                            <div class="rounded-xl bg-ivt-paper-2 px-3 py-2.5">
                                <p class="text-[11px] uppercase tracking-wider text-ivt-ink-soft/60 mb-1">Adresă sediu</p>
                                <p class="text-ivt-ink">{{ anafResult.address ?? '—' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Listings -->
                    <div :class="card">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-ivt-ink">Anunțuri</h3>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-for="(count, status) in listingCounts"
                                    :key="status"
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    :class="(listingStatus[status] ?? {}).classes ?? 'bg-ivt-paper-2 text-ivt-ink-soft'"
                                >
                                    {{ (listingStatus[status] ?? {}).label ?? status }}: {{ count }}
                                </span>
                            </div>
                        </div>

                        <p v-if="listings.length === 0" class="rounded-xl bg-ivt-paper-2 px-4 py-6 text-center text-sm text-ivt-ink-faint">Niciun anunț încă.</p>
                        <ul v-else class="divide-y divide-ivt-line">
                            <li v-for="listing in listings" :key="listing.id" class="flex items-center justify-between gap-4 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-ivt-ink">{{ listing.title }}</p>
                                    <p class="text-xs text-ivt-ink-soft">{{ formatPrice(listing) }} · {{ listing.views_count }} vizualizări</p>
                                </div>
                                <span
                                    class="flex-none rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    :class="(listingStatus[listing.status] ?? {}).classes ?? 'bg-ivt-paper-2 text-ivt-ink-soft'"
                                >
                                    {{ (listingStatus[listing.status] ?? {}).label ?? listing.status }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <!-- Reviews -->
                    <div :class="card">
                        <h3 class="mb-3 text-sm font-semibold text-ivt-ink">Recenzii recente</h3>
                        <p v-if="reviews.length === 0" class="rounded-xl bg-ivt-paper-2 px-4 py-6 text-center text-sm text-ivt-ink-faint">Nicio recenzie încă.</p>
                        <ul v-else class="space-y-3">
                            <li v-for="review in reviews" :key="review.id" class="rounded-xl bg-ivt-paper-2 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-medium text-ivt-ink">{{ review.user?.name ?? 'Anonim' }}</p>
                                    <div class="flex items-center gap-0.5" :aria-label="`${review.rating} din 5`">
                                        <IconStar
                                            v-for="i in 5" :key="i"
                                            class="h-3.5 w-3.5"
                                            :class="i <= review.rating ? 'fill-ivt-accent-bright text-ivt-accent-bright' : 'text-ivt-ink-faint/40'"
                                        />
                                    </div>
                                </div>
                                <p v-if="review.comment" class="mt-1 text-sm text-ivt-ink-soft">{{ review.comment }}</p>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="min-w-0 space-y-5">
                    <div :class="card">
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                            <IconUser class="h-4 w-4 text-primary" /> Cont utilizator
                        </h3>
                        <p class="text-sm font-medium text-ivt-ink">{{ provider.user?.name }}</p>
                        <p class="truncate text-xs text-ivt-ink-soft" :title="provider.user?.email">{{ provider.user?.email }}</p>
                    </div>

                    <div :class="card">
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                            <IconCreditCard class="h-4 w-4 text-primary" /> Abonament
                        </h3>
                        <template v-if="provider.subscription">
                            <p class="text-sm font-medium text-ivt-ink">{{ provider.subscription.plan_name }}</p>
                            <p class="mt-1 text-xs text-ivt-ink-soft">
                                {{ provider.subscription.starts_at }} — {{ provider.subscription.ends_at ?? 'nedeterminat' }}
                                <span v-if="provider.subscription.is_overdue" class="font-semibold text-danger-600">· termen depășit</span>
                            </p>
                        </template>
                        <p v-else class="text-sm text-ivt-ink-faint">Fără abonament activ.</p>

                        <div v-if="canManageSubscription" class="mt-3 flex flex-wrap gap-3 text-[13px] font-semibold">
                            <button type="button" class="text-primary hover:text-primary-bright" @click="openSubscription('assign')">
                                {{ provider.subscription ? 'Schimbă planul' : 'Atribuie plan' }}
                            </button>
                            <template v-if="provider.subscription">
                                <button type="button" class="text-primary hover:text-primary-bright" @click="openSubscription('extend')">Prelungește</button>
                                <button type="button" class="text-danger-600 hover:text-danger-700" @click="openSubscription('cancel')">Anulează</button>
                            </template>
                        </div>

                        <div v-if="invoices.length" class="mt-4 space-y-2 border-t border-ivt-line pt-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">Facturi recente</p>
                            <div v-for="invoice in invoices" :key="invoice.id" class="flex items-center justify-between text-sm">
                                <span class="text-ivt-ink-soft">{{ invoice.number }}</span>
                                <span class="tabular-nums text-ivt-ink">{{ invoice.amount }} {{ invoice.currency }}</span>
                            </div>
                        </div>
                    </div>

                    <div :class="card">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                            <IconClock class="h-4 w-4 text-primary" /> Istoric
                        </h3>
                        <ul>
                            <li v-for="(item, index) in history" :key="index" class="relative flex gap-3 pb-4 last:pb-0">
                                <span v-if="index < history.length - 1" class="absolute bottom-0 left-4 top-8 w-px bg-ivt-paper-3"></span>
                                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full" :class="item.tone">
                                    <component :is="item.icon" class="h-3.5 w-3.5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-ivt-ink">{{ item.label }}</p>
                                    <p class="text-xs text-ivt-ink-soft">{{ item.date }}</p>
                                    <p v-if="item.reason" class="mt-1 text-xs italic text-ivt-ink-soft">"{{ item.reason }}"</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <SubscriptionDialogs :target="subscriptionTarget" :plans="plans" @close="subscriptionTarget = null" />

        <ConfirmDialog
            v-model:show="showApproveModal"
            variant="primary"
            title="Aprobi acest furnizor?"
            :message="`Contul „${provider.company_name}” va fi activat, iar furnizorul va fi notificat.`"
            confirm-label="Da, aprobă"
            :processing="processing"
            @confirm="approve"
        />

        <ReasonModal
            :show="showRejectModal"
            title="Respinge furnizorul"
            description="Motivul va fi trimis furnizorului prin email."
            confirm-label="Respinge"
            confirm-class="bg-danger-600 hover:bg-danger-700"
            :processing="processing"
            @close="showRejectModal = false"
            @confirm="reject"
        />

        <ReasonModal
            :show="showSuspendModal"
            title="Suspendă furnizorul"
            description="Motivul va fi trimis furnizorului prin email. Anunțurile sale nu vor mai fi vizibile public."
            confirm-label="Suspendă"
            confirm-class="bg-danger-600 hover:bg-danger-700"
            :processing="processing"
            @close="showSuspendModal = false"
            @confirm="suspend"
        />
    </Layout>
</template>
