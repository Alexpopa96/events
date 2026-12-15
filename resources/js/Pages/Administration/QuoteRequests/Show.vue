<script setup>
import RichContent from '@/Components/RichContent.vue';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    IconArrowLeft,
    IconMapPin,
    IconPhone,
    IconEnvelope,
    IconCalendarBlank,
    IconUsers,
    IconWallet,
    IconCheck,
    IconCheckCircle,
    IconXCircle,
    IconPaperPlaneTilt,
    IconConfetti,
    IconShieldCheck,
    IconArrowSquareOut,
    IconWarning,
    IconChatText,
    IconClock,
    IconNote,
    IconSparkle,
    IconUser,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import ReasonModal from '@/Components/Admin/ReasonModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    quoteRequest: Object,
});

const processing = ref(false);
const showRejectModal = ref(false);
const showApproveModal = ref(false);

const approve = () => {
    processing.value = true;
    router.post(route('administration.quote-requests.approve', props.quoteRequest.id), {}, {
        preserveScroll: true,
        onSuccess: () => { showApproveModal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const reject = (reason) => {
    processing.value = true;
    router.post(route('administration.quote-requests.reject', props.quoteRequest.id), { reason }, {
        preserveScroll: true,
        onSuccess: () => { showRejectModal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const eventTypeLabels = {
    nunta: 'Nuntă',
    botez: 'Botez',
    aniversare: 'Aniversare',
    corporate: 'Eveniment corporate',
    'petrecere-privata': 'Petrecere privată',
    concert: 'Concert / Festival',
    altul: 'Alt tip de eveniment',
};

const locationLabel = computed(() => {
    const parts = [props.quoteRequest.locality?.name, props.quoteRequest.county?.name].filter(Boolean);
    return parts.length ? parts.join(', ') : '—';
});

const initials = computed(() =>
    (props.quoteRequest.name ?? '')
        .split(/\s+/)
        .filter((word) => /^[\p{L}\p{N}]/u.test(word))
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('')
);

const days = (count) => (count === 1 ? '1 zi' : `${count} ${count % 100 >= 1 && count % 100 <= 19 ? '' : 'de '}zile`);

// An event close by leaves providers little time to send offers.
const eventCountdown = computed(() => {
    const left = props.quoteRequest.days_until_event;
    if (left === null || left === undefined) return null;
    if (left < 0) return { text: `a trecut de ${days(-left)}`, tone: 'text-ivt-ink-faint' };

    const tone = left <= 14 ? 'text-danger-600' : 'text-ivt-ink-soft';
    if (left === 0) return { text: 'chiar azi', tone };

    return { text: left === 1 ? 'mâine' : `peste ${days(left)}`, tone };
});

// event_date arrives as "d.m.Y".
const eventDate = computed(() => {
    if (!props.quoteRequest.event_date) return null;

    const [day, month, year] = props.quoteRequest.event_date.split('.').map(Number);
    const date = new Date(year, month - 1, day);

    return {
        day,
        month: date.toLocaleDateString('ro-RO', { month: 'short' }).replace('.', ''),
        year,
        weekday: date.toLocaleDateString('ro-RO', { weekday: 'long' }),
        full: date.toLocaleDateString('ro-RO', { day: 'numeric', month: 'long', year: 'numeric' }),
    };
});

const facts = computed(() => [
    { label: 'Tip eveniment', value: eventTypeLabels[props.quoteRequest.event_type], icon: IconConfetti },
    { label: 'Locație', value: locationLabel.value === '—' ? null : locationLabel.value, icon: IconMapPin },
    { label: 'Invitați', value: props.quoteRequest.guest_count, icon: IconUsers },
    { label: 'Buget estimat', value: props.quoteRequest.budget_range, icon: IconWallet },
]);

const contacts = computed(() => {
    const { email, phone } = props.quoteRequest;

    return [
        { label: 'Email', value: email, href: `mailto:${email}`, icon: IconEnvelope },
        { label: 'Telefon', value: phone, href: `tel:${phone}`, icon: IconPhone },
    ].filter((contact) => contact.value);
});

const history = computed(() => {
    const items = [
        { label: 'Trimisă', date: props.quoteRequest.created_at, icon: IconPaperPlaneTilt, tone: 'text-ivt-ink-soft bg-ivt-paper-2' },
    ];

    if (props.quoteRequest.approved_at) {
        items.push({ label: 'Aprobată', date: props.quoteRequest.approved_at, icon: IconCheckCircle, tone: 'text-success-600 bg-success-50' });
    }
    if (props.quoteRequest.rejected_at) {
        items.push({ label: 'Respinsă', date: props.quoteRequest.rejected_at, reason: props.quoteRequest.rejection_reason, icon: IconXCircle, tone: 'text-danger-600 bg-danger-50' });
    }

    return items;
});

const card = 'rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7';
const sectionIcon = 'flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary';
</script>

<template>
    <Head :title="quoteRequest.title" />
    <Layout :title="quoteRequest.title" :breadcrumbs="['Administrare', 'Cereri de ofertă', quoteRequest.title]">
        <div class="space-y-6">
            <!-- Hero -->
            <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-6 text-ivt-on-dark sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-blue/30 blur-3xl"></div>
                <div class="relative">
                    <Link
                        :href="route('administration.quote-requests.index')"
                        class="group inline-flex items-center gap-1.5 text-xs font-semibold text-ivt-on-dark-dim transition-colors hover:text-white"
                    >
                        <IconArrowLeft class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" /> Toate cererile
                    </Link>

                    <div class="mt-5 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :status="quoteRequest.status" />
                                <span v-if="quoteRequest.category" class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">{{ quoteRequest.category.name }}</span>
                            </div>
                            <h2 class="mt-3 break-words font-display text-2xl font-semibold tracking-tight text-white sm:text-4xl">{{ quoteRequest.title }}</h2>
                            <p class="mt-2 text-sm text-ivt-on-dark-dim">Cererea #{{ quoteRequest.id }} · trimisă {{ quoteRequest.created_at }}</p>
                        </div>

                        <div v-if="quoteRequest.status === 'pending_review' || quoteRequest.status === 'rejected'" class="flex flex-none flex-wrap items-center gap-2">
                            <button
                                type="button"
                                :disabled="processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-primary px-6 py-3 text-sm font-semibold text-white shadow-glow-primary transition-colors hover:bg-primary-bright disabled:opacity-50"
                                @click="showApproveModal = true"
                            >
                                <IconCheckCircle class="h-4 w-4" /> Aprobă
                            </button>
                            <button
                                v-if="quoteRequest.status === 'pending_review'"
                                type="button"
                                :disabled="processing"
                                class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/5 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/15 disabled:opacity-50"
                                @click="showRejectModal = true"
                            >
                                <IconXCircle class="h-4 w-4" /> Respinge
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div
                v-if="quoteRequest.status === 'pending_review'"
                class="flex items-center gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 text-sm text-warning-700"
            >
                <IconWarning class="h-5 w-5 flex-none" />
                Cererea așteaptă moderare. După aprobare devine vizibilă furnizorilor potriviți.
            </div>
            <div
                v-else-if="quoteRequest.status === 'rejected' && quoteRequest.rejection_reason"
                class="flex gap-3 rounded-2xl border border-danger-200 bg-danger-50 px-5 py-4 text-sm text-danger-700"
            >
                <IconXCircle class="mt-0.5 h-5 w-5 flex-none" />
                <div>
                    <p class="font-semibold">Motivul respingerii</p>
                    <p class="mt-0.5">{{ quoteRequest.rejection_reason }}</p>
                </div>
            </div>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="min-w-0 space-y-6">
                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconCalendarBlank class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Evenimentul</h3>
                        </div>

                        <div class="mt-6 flex flex-col gap-4 md:flex-row">
                            <!-- Calendar leaf -->
                            <div class="flex flex-none items-center gap-4 rounded-2xl bg-ivt-paper-2/60 p-4 md:w-44 md:flex-col md:justify-center md:text-center">
                                <div v-if="eventDate" class="w-24 flex-none overflow-hidden rounded-2xl border border-ivt-line bg-white text-center shadow-ivt-soft">
                                    <p class="bg-primary py-1 text-xs font-bold uppercase tracking-widest text-white">{{ eventDate.month }}</p>
                                    <p class="pt-2 font-display text-4xl font-bold leading-none tabular-nums text-ivt-ink">{{ eventDate.day }}</p>
                                    <p class="pb-2 pt-1 text-xs tabular-nums text-ivt-ink-faint">{{ eventDate.year }}</p>
                                </div>
                                <span v-else class="flex h-20 w-20 flex-none items-center justify-center rounded-2xl bg-white text-ivt-ink-faint">
                                    <IconCalendarBlank class="h-7 w-7" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold capitalize text-ivt-ink">{{ eventDate?.weekday ?? 'Fără dată' }}</p>
                                    <p v-if="eventCountdown" class="mt-0.5 text-xs font-semibold" :class="eventCountdown.tone">{{ eventCountdown.text }}</p>
                                    <span class="sr-only">{{ eventDate?.full }}</span>
                                </div>
                            </div>

                            <dl class="grid min-w-0 flex-1 gap-3 sm:grid-cols-2">
                                <div v-for="fact in facts" :key="fact.label" class="flex min-w-0 items-center gap-3 rounded-2xl border border-ivt-line p-4">
                                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-primary">
                                        <component :is="fact.icon" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">{{ fact.label }}</dt>
                                        <dd class="mt-0.5 break-words text-sm font-bold" :class="fact.value ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ fact.value ?? 'Nespecificat' }}</dd>
                                    </div>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconChatText class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Ce își dorește clientul</h3>
                        </div>

                        <RichContent v-if="quoteRequest.message" :html="quoteRequest.message" class="mt-5 border-l-4 border-primary/30 pl-4 text-[15px] leading-relaxed text-ivt-ink" />
                        <p v-else class="mt-5 text-sm text-ivt-ink-faint">Clientul nu a adăugat o descriere.</p>

                        <div v-if="quoteRequest.preferences?.length" class="mt-6 border-t border-ivt-line pt-5">
                            <h4 class="flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                                <IconSparkle class="h-4 w-4 text-primary" /> Preferințe
                            </h4>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                <li v-for="preference in quoteRequest.preferences" :key="preference" class="inline-flex items-center gap-1.5 rounded-full bg-primary/5 px-3.5 py-2 text-sm font-medium text-ivt-ink">
                                    <IconCheck class="h-4 w-4 flex-none text-primary" /> {{ preference }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="quoteRequest.notes" class="mt-6 rounded-2xl bg-ivt-paper-2/60 p-4">
                            <h4 class="flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                                <IconNote class="h-4 w-4 text-primary" /> Note suplimentare
                            </h4>
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-ivt-ink-soft">{{ quoteRequest.notes }}</p>
                        </div>
                    </section>
                </div>

                <aside class="space-y-6 xl:sticky xl:top-28">
                    <section :class="card">
                        <div class="flex flex-col items-center text-center">
                            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">{{ initials }}</span>
                            <h3 class="mt-3 max-w-full break-words font-display text-lg text-ivt-ink">{{ quoteRequest.name }}</h3>
                            <p v-if="quoteRequest.contact_method" class="text-xs text-ivt-ink-soft">Preferă: {{ quoteRequest.contact_method }}</p>
                        </div>

                        <div class="mt-5 space-y-2">
                            <a
                                v-for="contact in contacts"
                                :key="contact.label"
                                :href="contact.href"
                                class="group flex min-w-0 items-center gap-3 rounded-2xl bg-ivt-paper-2/60 p-3 transition-colors hover:bg-ivt-paper-2"
                            >
                                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-white text-primary">
                                    <component :is="contact.icon" class="h-4 w-4" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">{{ contact.label }}</span>
                                    <span class="block truncate text-sm text-ivt-ink" :title="contact.value">{{ contact.value }}</span>
                                </span>
                                <IconArrowSquareOut class="h-3.5 w-3.5 flex-none text-ivt-ink-faint group-hover:text-primary" />
                            </a>
                        </div>

                        <p v-if="quoteRequest.platform_only" class="mt-3 flex items-start gap-2 rounded-2xl border border-primary/20 bg-primary/5 p-3 text-xs text-ivt-ink">
                            <IconShieldCheck class="h-4 w-4 flex-none text-primary" />
                            Clientul dorește să fie contactat doar prin platformă.
                        </p>

                        <div v-if="quoteRequest.user" class="mt-5 flex items-start gap-3 border-t border-ivt-line pt-4">
                            <IconUser class="mt-0.5 h-4 w-4 flex-none text-ivt-ink-faint" />
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">Cont utilizator</p>
                                <p class="mt-1 text-sm font-medium text-ivt-ink">{{ quoteRequest.user.name }}</p>
                                <p class="break-all text-xs text-ivt-ink-soft">{{ quoteRequest.user.email }}</p>
                            </div>
                        </div>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconClock class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Istoric</h3>
                        </div>
                        <ol class="mt-5 space-y-5">
                            <li v-for="(item, index) in history" :key="index" class="relative flex gap-3">
                                <span v-if="index < history.length - 1" class="absolute -bottom-5 left-4 top-9 w-px bg-ivt-line" aria-hidden="true"></span>
                                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full" :class="item.tone">
                                    <component :is="item.icon" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ivt-ink">{{ item.label }}</p>
                                    <p class="text-xs tabular-nums text-ivt-ink-soft">{{ item.date }}</p>
                                </div>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>
        </div>

        <ConfirmDialog
            v-model:show="showApproveModal"
            variant="primary"
            title="Aprobi această cerere?"
            :message="`Cererea „${quoteRequest.title}” va deveni vizibilă furnizorilor, iar clientul va primi un email de confirmare.`"
            confirm-label="Da, aprobă"
            :processing="processing"
            @confirm="approve"
        />

        <ReasonModal
            :show="showRejectModal"
            title="Respinge cererea"
            description="Motivul va fi trimis clientului prin email."
            confirm-label="Respinge"
            confirm-class="bg-danger-600 hover:bg-danger-700"
            :processing="processing"
            @close="showRejectModal = false"
            @confirm="reject"
        />
    </Layout>
</template>
