<script setup>
import RichContent from '@/Components/RichContent.vue';
import { computed, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    IconCheck,
    IconClock,
    IconCheckCircle,
    IconXCircle,
    IconLock,
    IconCaretRight,
    IconSparkle,
    IconCalendarDays,
    IconMapPin,
    IconUsers,
    IconMoney,
    IconTag,
    IconUser,
    IconChats,
    IconCopy,
    IconPencilSimple,
    IconBellRinging,
    IconShieldCheck,
    IconPlus,
    IconHome,
    IconWarning,
} from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';

const props = defineProps({
    quoteRequest: Object,
    package: { type: Array, default: () => [] },
});

// `package` is a reserved word, so it's aliased for use in the template.
const pkg = computed(() => props.package);

const eventTypeLabel = computed(() => props.quoteRequest.event_type_label ?? '–');

const locationLabel = computed(() => [props.quoteRequest.city, props.quoteRequest.county].filter(Boolean).join(', ') || '–');

const code = computed(() => `#CR${String(props.quoteRequest.id).padStart(5, '0')}`);

const statusConfig = computed(() => ({
    pending_review: {
        icon: IconClock,
        badge: 'from-warning-400 to-warning-600 shadow-glow-accent',
        pill: 'bg-warning-50 text-warning-700 ring-warning-200',
        dot: 'bg-warning-500',
        pillLabel: 'În așteptare aprobare',
        eyebrow: 'Cerere trimisă',
        title: 'Gata! Cererea ta',
        highlight: 'a fost trimisă.',
        description: 'O verificăm rapid ca să respecte regulile platformei — de obicei în mai puțin de 24 de ore. Primești un email imediat ce devine vizibilă furnizorilor.',
    },
    open: {
        icon: IconCheckCircle,
        badge: 'from-success-400 to-success-600 shadow-glow-success',
        pill: 'bg-success-50 text-success-700 ring-success-200',
        dot: 'bg-success-500',
        pillLabel: 'Publicată',
        eyebrow: 'Cerere publicată',
        title: 'Cererea ta este',
        highlight: 'live acum.',
        description: 'Furnizorii din categoria și zona aleasă o pot vedea deja. Cei interesați te vor contacta direct, pe metoda de contact preferată.',
    },
    rejected: {
        icon: IconXCircle,
        badge: 'from-danger-400 to-danger-600 shadow-glow-primary',
        pill: 'bg-danger-50 text-danger-700 ring-danger-200',
        dot: 'bg-danger-500',
        pillLabel: 'Respinsă',
        eyebrow: 'Cerere respinsă',
        title: 'Cererea ta',
        highlight: 'nu a fost aprobată.',
        description: 'Cererea nu respectă regulile platformei. Poți publica una nouă, ținând cont de motivul de mai jos.',
    },
    closed: {
        icon: IconLock,
        badge: 'from-ivt-ink-faint to-ivt-ink-soft shadow-ivt-soft',
        pill: 'bg-ivt-paper-2 text-ivt-ink-soft ring-ivt-line',
        dot: 'bg-ivt-ink-faint',
        pillLabel: 'Închisă',
        eyebrow: 'Cerere închisă',
        title: 'Cererea ta',
        highlight: 'este închisă.',
        description: 'Această cerere nu mai este activă și nu mai este vizibilă furnizorilor.',
    },
}[props.quoteRequest.status]));

const isSuccessful = computed(() => ['pending_review', 'open'].includes(props.quoteRequest.status));

const steps = [
    { title: 'Trimisă', description: 'Cererea a ajuns la noi', icon: IconCheck },
    { title: 'În verificare', description: 'Moderare de echipa EventsHub', icon: IconShieldCheck },
    { title: 'Publicată', description: 'Vizibilă furnizorilor potriviți', icon: IconBellRinging },
    { title: 'Primești oferte', description: 'Furnizorii te contactează', icon: IconChats },
];

const activeStepIndex = computed(() => (props.quoteRequest.status === 'open' ? 3 : 1));
const progressPercent = computed(() => (activeStepIndex.value / (steps.length - 1)) * 100);

// Every service in this submission, with its own budget (a lone request is a list of one).
const services = computed(() => [
    { id: props.quoteRequest.id, category: props.quoteRequest.category, budget_range: props.quoteRequest.budget_range },
    ...props.package,
].sort((a, b) => a.id - b.id));
const activeService = ref('all');
const currentService = computed(() => services.value.find((service) => service.id === activeService.value) ?? null);
const hasServiceBudgets = computed(() => services.value.some((service) => service.budget_range));
const isPackage = computed(() => services.value.length > 1);

const facts = computed(() => [
    { label: 'Tip eveniment', value: eventTypeLabel.value, icon: IconSparkle },
    { label: 'Dată', value: props.quoteRequest.event_date || 'Flexibilă', icon: IconCalendarDays },
    { label: 'Locație', value: locationLabel.value, icon: IconMapPin },
    { label: 'Nr. invitați', value: props.quoteRequest.guest_count || '–', icon: IconUsers },
    { label: 'Buget estimat', value: props.quoteRequest.budget_range || 'Nespecificat', icon: IconMoney },
    { label: 'Contact preferat', value: props.quoteRequest.contact_method || '–', icon: IconChats },
]);

const nextSteps = computed(() => (props.quoteRequest.status === 'open'
    ? [
        { icon: IconBellRinging, title: 'Fii atent la notificări', text: 'Furnizorii interesați te contactează direct, pe metoda aleasă.' },
        { icon: IconChats, title: 'Compară ofertele', text: 'Le găsești pe toate în „Cererile mele”, alături de cerere.' },
        { icon: IconCheckCircle, title: 'Alege furnizorul', text: 'Închide cererea când ai găsit ce căutai.' },
    ]
    : [
        { icon: IconShieldCheck, title: 'Verificăm cererea', text: 'De obicei în mai puțin de 24 de ore.' },
        { icon: IconBellRinging, title: 'Primești un email', text: 'Imediat ce cererea devine vizibilă furnizorilor.' },
        { icon: IconChats, title: 'Vin ofertele', text: 'Furnizorii potriviți te contactează direct.' },
    ]));

// The secondary details stay folded on phones, open on desktop.
const moreDetails = ref(null);
onMounted(() => {
    if (moreDetails.value && window.matchMedia('(min-width: 1024px)').matches) moreDetails.value.open = true;
});

const copied = ref(false);
let copiedTimer = null;

async function copyCode() {
    try {
        await navigator.clipboard.writeText(code.value);
        copied.value = true;
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => (copied.value = false), 1800);
    } catch {
        // Clipboard can be unavailable (insecure context); the code stays visible anyway.
    }
}

// Decorative confetti around the success badge: [left %, top %, size px, colour, delay s].
const confetti = [
    [6, 18, 8, 'bg-primary', 0], [16, 70, 6, 'bg-ivt-blue', 0.4], [28, 8, 5, 'bg-ivt-accent-bright', 0.8],
    [72, 12, 7, 'bg-ivt-blue', 0.2], [86, 62, 9, 'bg-primary', 0.6], [94, 22, 5, 'bg-ivt-accent-bright', 1],
    [60, 86, 6, 'bg-ivt-teal', 0.3], [38, 90, 5, 'bg-primary-bright', 0.9],
];
</script>

<template>
    <Head title="Cererea ta a fost trimisă — EventsHub" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- Service tabs: always on top; on phones they stay under the app bar while scrolling. -->
            <div v-if="isPackage" class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 py-2.5 backdrop-blur-xl sm:px-6 lg:top-24 lg:px-8">
                <div class="mx-auto max-w-6xl">
                    <div class="scroll-row !gap-2 !pb-0" role="tablist">
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeService === 'all'"
                            class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-2 text-[13.5px] font-semibold transition-colors"
                            :class="activeService === 'all' ? 'bg-primary text-white shadow-glow-primary' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'"
                            @click="activeService = 'all'"
                        >Toate <span class="ml-1 tabular-nums opacity-70">{{ services.length }}</span></button>
                        <button
                            v-for="service in services"
                            :key="service.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeService === service.id"
                            class="pressable flex-none snap-start whitespace-nowrap rounded-full px-4 py-2 text-[13.5px] font-semibold transition-colors"
                            :class="activeService === service.id ? 'bg-primary text-white shadow-glow-primary' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line'"
                            @click="activeService = service.id"
                        >{{ service.category }}</button>
                    </div>
                </div>
            </div>

            <!-- HERO -->
            <section class="relative pt-2 lg:pt-10">
                <div class="pointer-events-none absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_bottom,#000_60%,transparent)]" aria-hidden="true">
                    <div class="absolute -left-40 -top-40 h-[520px] w-[520px] rounded-full bg-primary/15 blur-3xl animate-float-slow" />
                    <div class="absolute -right-32 top-10 h-[460px] w-[460px] rounded-full bg-ivt-blue/15 blur-3xl animate-float-slower" />
                    <div class="absolute bottom-0 left-1/3 h-[300px] w-[300px] rounded-full bg-ivt-accent-bright/15 blur-3xl animate-float-slower" />
                    <div
                        class="absolute inset-0 opacity-[0.35]"
                        style="background-image: radial-gradient(rgba(11,16,32,0.12) 1px, transparent 1px); background-size: 22px 22px; mask-image: radial-gradient(ellipse 60% 55% at 50% 35%, #000 30%, transparent 75%);"
                    />
                </div>

                <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <nav class="hidden flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint lg:flex" aria-label="Breadcrumb">
                        <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <Link :href="route('quote-requests.index')" class="transition-colors hover:text-primary">Cererile mele</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="text-ivt-ink-soft">{{ code }}</span>
                    </nav>

                    <div class="mx-auto flex max-w-2xl flex-col items-center pb-8 pt-4 text-center lg:pb-16 lg:pt-14">
                        <!-- Badge with confetti -->
                        <div v-reveal class="relative h-28 w-40">
                            <template v-if="isSuccessful">
                                <span
                                    v-for="([left, top, size, color, delay], i) in confetti"
                                    :key="i"
                                    class="absolute rounded-full opacity-80 animate-float-slow"
                                    :class="[color, i % 3 === 0 ? 'rounded-sm rotate-45' : '']"
                                    :style="{ left: `${left}%`, top: `${top}%`, width: `${size}px`, height: `${size}px`, animationDelay: `${delay}s` }"
                                    aria-hidden="true"
                                />
                            </template>
                            <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
                                <span class="absolute -inset-3 rounded-full bg-gradient-to-br from-primary/25 via-ivt-blue/20 to-ivt-accent-bright/25 blur-md" aria-hidden="true" />
                                <span class="absolute -inset-1.5 rounded-full border border-dashed border-ivt-blue/30 animate-spin-slow" aria-hidden="true" />
                                <span class="relative flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br text-white ring-4 ring-white" :class="statusConfig.badge">
                                    <component :is="statusConfig.icon" class="h-10 w-10" stroke-width="1.75" />
                                </span>
                            </div>
                        </div>

                        <p class="mt-6 inline-flex items-center gap-2 rounded-full px-3.5 py-1 text-[12px] font-bold uppercase tracking-[0.08em] ring-1" :class="statusConfig.pill">
                            <span class="relative flex h-2 w-2">
                                <span v-if="isSuccessful" class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-60" :class="statusConfig.dot" />
                                <span class="relative inline-flex h-2 w-2 rounded-full" :class="statusConfig.dot" />
                            </span>
                            {{ statusConfig.pillLabel }}
                        </p>

                        <h1 class="mt-4 text-balance font-display text-[32px] !font-extrabold leading-[1.08] tracking-tight text-ivt-ink sm:text-[44px] lg:mt-5 lg:text-[52px] lg:!font-bold">
                            {{ statusConfig.title }}
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">{{ statusConfig.highlight }}</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-4 max-w-xl text-[16px] leading-relaxed text-ivt-ink-soft lg:mt-6 lg:text-[15.5px]">{{ statusConfig.description }}</p>

                        <div
                            v-if="quoteRequest.status === 'rejected' && quoteRequest.rejection_reason"
                            class="mt-6 flex w-full max-w-xl items-start gap-3 rounded-2xl border border-danger-200 bg-danger-50 p-4 text-left"
                        >
                            <IconWarning class="mt-0.5 h-5 w-5 flex-none text-danger-600" />
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-danger-700">Motivul respingerii</p>
                                <p class="mt-1 text-sm leading-relaxed text-ivt-ink">{{ quoteRequest.rejection_reason }}</p>
                            </div>
                        </div>

                        <div class="mt-7 flex flex-wrap items-center justify-center gap-2.5 text-[13px]">
                            <span class="inline-flex items-center gap-2 rounded-full bg-ivt-paper-2 px-3.5 py-2 text-ivt-ink-soft">
                                <IconClock class="h-4 w-4 text-ivt-blue" />
                                Trimisă pe <b class="font-semibold text-ivt-ink">{{ quoteRequest.created_at }}</b>
                            </span>
                            <button
                                type="button"
                                class="group inline-flex items-center gap-2 rounded-full bg-ivt-paper-2 px-3.5 py-2 text-ivt-ink-soft transition-colors hover:text-ivt-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                                :aria-label="`Copiază codul cererii ${code}`"
                                @click="copyCode"
                            >
                                <IconTag class="h-4 w-4 text-ivt-blue" />
                                Cod <b class="font-semibold text-ivt-ink">{{ code }}</b>
                                <IconCheck v-if="copied" class="h-3.5 w-3.5 text-success-600" />
                                <IconCopy v-else class="h-3.5 w-3.5 text-ivt-ink-faint transition-colors group-hover:text-primary" />
                            </button>
                        </div>
                    </div>

                    <!-- PROGRESS -->
                    <div v-if="isSuccessful" v-reveal class="mx-auto hidden max-w-4xl rounded-[28px] bg-ivt-paper-2 p-5 sm:block sm:p-7">
                        <div class="relative">
                            <!-- Track (desktop) -->
                            <div class="absolute left-[12.5%] right-[12.5%] top-5 hidden h-1 rounded-full bg-ivt-paper-3 sm:block" aria-hidden="true">
                                <div class="h-full rounded-full bg-brand transition-[width] duration-1000" :style="{ width: `${progressPercent}%` }" />
                            </div>

                            <ol class="relative grid gap-4 sm:grid-cols-4 sm:gap-2">
                                <li v-for="(step, index) in steps" :key="step.title" class="flex items-center gap-4 sm:flex-col sm:gap-3 sm:text-center">
                                    <span
                                        class="relative flex h-10 w-10 flex-none items-center justify-center rounded-full text-sm font-bold ring-4 ring-ivt-paper-2 transition-all"
                                        :class="index < activeStepIndex
                                            ? 'bg-brand text-white shadow-glow-primary'
                                            : index === activeStepIndex
                                                ? 'bg-white text-primary ring-primary/20 animate-pulse-glow'
                                                : 'bg-ivt-paper-2 text-ivt-ink-faint'"
                                    >
                                        <IconCheck v-if="index < activeStepIndex" class="h-5 w-5" stroke-width="2.5" />
                                        <component :is="step.icon" v-else class="h-5 w-5" />
                                    </span>
                                    <span class="min-w-0">
                                        <b class="block text-[13.5px]" :class="index <= activeStepIndex ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ step.title }}</b>
                                        <span class="block text-[12px] text-ivt-ink-faint">
                                            <template v-if="index === activeStepIndex">
                                                <span class="font-semibold text-primary">Acum · </span>
                                            </template>{{ step.description }}
                                        </span>
                                    </span>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <!-- DETAILS + NEXT STEPS -->
            <section class="pb-40 pt-6 lg:py-16 lg:pb-28">
                <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:px-6 lg:grid-cols-[1fr_360px] lg:px-8">
                    <!-- Details -->
                    <div v-reveal class="space-y-4 max-lg:order-2">
                        <!-- Headline -->
                        <div class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep via-primary to-ivt-blue p-6 text-white sm:p-8">
                            <span class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full bg-white/10" />
                            <span class="pointer-events-none absolute -bottom-16 right-10 h-40 w-40 rounded-full bg-primary-bright/50 blur-2xl" />
                            <div class="relative">
                                <p class="text-[12px] font-bold uppercase tracking-[0.1em] text-white/75">{{ currentService ? currentService.category : (isPackage ? `Pachet · ${services.length} servicii` : quoteRequest.category) }}</p>
                                <h2 class="mt-1.5 break-words font-display text-[26px] !font-extrabold leading-tight text-white sm:text-[30px]">{{ quoteRequest.title }}</h2>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconCalendarDays class="h-4 w-4" /> {{ eventTypeLabel }} · {{ quoteRequest.event_date || 'Dată flexibilă' }}</span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconMapPin class="h-4 w-4" /> {{ locationLabel }}</span>
                                    <span v-if="quoteRequest.guest_count" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconUsers class="h-4 w-4" /> {{ quoteRequest.guest_count }} invitați</span>
                                </div>
                            </div>
                        </div>

                        <!-- Services + itemised budget -->
                        <div class="rounded-[28px] bg-white p-4 ring-1 ring-ivt-line sm:p-6">
                            <p class="px-1 text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">{{ isPackage ? 'Servicii și buget defalcat' : 'Serviciu și buget' }}</p>

                            <!-- One service -->
                            <div v-if="currentService" class="mt-4 rounded-[22px] bg-ivt-paper-2 p-5">
                                <p class="text-[13px] font-semibold text-ivt-ink-soft">{{ currentService.category }}</p>
                                <p class="mt-1 font-display text-[28px] !font-extrabold leading-tight" :class="currentService.budget_range ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ currentService.budget_range || 'Buget nespecificat' }}</p>
                                <Link :href="route('quote-requests.show', currentService.id)" class="pressable mt-4 inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-[13.5px] font-semibold text-primary ring-1 ring-ivt-line">
                                    Vezi cererea <IconCaretRight class="h-4 w-4" />
                                </Link>
                            </div>

                            <!-- All services -->
                            <ul v-else class="mt-2 divide-y divide-ivt-line">
                                <li v-for="service in services" :key="service.id" class="flex items-center justify-between gap-4 px-1 py-3">
                                    <span class="truncate text-[15px] font-semibold text-ivt-ink">{{ service.category }}</span>
                                    <span class="flex-none rounded-full px-3 py-1 text-[13px] font-bold" :class="service.budget_range ? 'bg-ivt-accent-bright/30 text-ivt-accent-ink' : 'bg-ivt-paper-2 text-ivt-ink-faint'">{{ service.budget_range || 'Nespecificat' }}</span>
                                </li>
                            </ul>
                            <p v-if="isPackage && !currentService" class="mt-3 px-1 text-[13px] leading-relaxed text-ivt-ink-faint">Am publicat câte o cerere pentru fiecare serviciu, ca fiecare furnizor s-o vadă în categoria lui. Fiecare are propriul buget, dar aceleași detalii de eveniment și contact.</p>
                        </div>

                        <details ref="moreDetails" class="group overflow-hidden rounded-[28px] bg-white ring-1 ring-ivt-line">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 sm:px-6 [&::-webkit-details-marker]:hidden">
                                <span class="text-[15px] font-bold text-ivt-ink">Toate detaliile cererii</span>
                                <IconCaretRight class="h-4 w-4 text-ivt-ink-faint transition-transform duration-200 group-open:rotate-90" />
                            </summary>
                            <ul class="divide-y divide-ivt-line border-t border-ivt-line">
                            <li v-if="quoteRequest.message" class="flex items-start gap-3.5 p-4 sm:px-6">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconTag class="h-5 w-5" stroke-width="1.6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Descriere</p>
                                    <RichContent :html="quoteRequest.message" class="mt-1 text-[14.5px] leading-relaxed text-ivt-ink" />
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconSparkle class="h-5 w-5" stroke-width="1.6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Preferințe</p>
                                    <div v-if="quoteRequest.preferences && quoteRequest.preferences.length" class="mt-1.5 flex flex-wrap gap-1.5">
                                        <span v-for="pref in quoteRequest.preferences" :key="pref" class="rounded-full bg-ivt-paper-2 px-2.5 py-1 text-[12.5px] font-semibold text-ivt-ink">{{ pref }}</span>
                                    </div>
                                    <p v-else class="mt-0.5 text-[15px] font-semibold text-ivt-ink-faint">Niciuna selectată</p>
                                </div>
                            </li>
                            <li v-if="quoteRequest.notes" class="flex items-start gap-3.5 p-4 sm:px-6">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconPencilSimple class="h-5 w-5" stroke-width="1.6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Alte detalii</p>
                                    <p class="mt-0.5 whitespace-pre-line break-words text-[15px] leading-snug text-ivt-ink">{{ quoteRequest.notes }}</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconUser class="h-5 w-5" stroke-width="1.6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Contact</p>
                                    <p class="mt-0.5 break-words text-[15px] font-semibold leading-snug text-ivt-ink">{{ quoteRequest.name || '–' }}</p>
                                    <p v-if="quoteRequest.phone" class="mt-0.5 text-[14px] text-ivt-ink-soft">{{ quoteRequest.phone }}</p>
                                    <p v-if="quoteRequest.email" class="mt-0.5 break-all text-[14px] text-ivt-ink-soft">{{ quoteRequest.email }}</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconChats class="h-5 w-5" stroke-width="1.6" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Cum te contactează furnizorii</p>
                                    <p class="mt-0.5 text-[15px] font-semibold leading-snug text-ivt-ink">{{ quoteRequest.platform_only ? 'Doar prin mesaje în platformă' : (quoteRequest.contact_method || '–') }}</p>
                                </div>
                            </li>
                        </ul>
                        </details>
                    </div>

                    <!-- Sidebar -->
                    <aside v-reveal class="space-y-6 max-lg:order-1 lg:sticky lg:top-32 lg:self-start">
                        <div v-if="isSuccessful" class="rounded-[28px] bg-white p-6 ring-1 ring-ivt-line">
                            <h3 class="font-display text-lg font-bold text-ivt-ink">Ce urmează?</h3>
                            <ol class="relative mt-5 space-y-5 before:absolute before:bottom-3 before:left-[17px] before:top-3 before:w-px before:bg-gradient-to-b before:from-primary/40 before:to-ivt-blue/10">
                                <li v-for="item in nextSteps" :key="item.title" class="relative flex gap-3.5">
                                    <span class="relative flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-blue-soft text-ivt-blue ring-4 ring-white">
                                        <component :is="item.icon" class="h-[18px] w-[18px]" />
                                    </span>
                                    <div class="pt-0.5">
                                        <p class="text-[14px] font-semibold text-ivt-ink">{{ item.title }}</p>
                                        <p class="mt-0.5 text-[13px] leading-relaxed text-ivt-ink-soft">{{ item.text }}</p>
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <div class="hidden rounded-[28px] bg-white p-6 ring-1 ring-ivt-line lg:block">
                            <div class="flex flex-col gap-2.5">
                                <Link :href="route('quote-requests.index')" class="btn-brand px-6 py-3.5 text-sm">
                                    Vezi cererile mele
                                    <IconCaretRight class="h-4 w-4" />
                                </Link>
                                <Link
                                    :href="route('quote-requests.create')"
                                    class="inline-flex items-center justify-center gap-2 rounded-full border border-ivt-line px-6 py-3 text-sm font-semibold text-ivt-ink transition-colors hover:border-ivt-blue/50 hover:bg-ivt-paper-2 hover:text-primary"
                                >
                                    <IconPlus class="h-4 w-4" /> Publică o altă cerere
                                </Link>
                                <Link
                                    :href="route('home')"
                                    class="inline-flex items-center justify-center gap-2 rounded-full px-6 py-2.5 text-sm font-semibold text-ivt-ink-soft transition-colors hover:text-primary"
                                >
                                    <IconHome class="h-4 w-4" /> Înapoi acasă
                                </Link>
                            </div>
                        </div>

                        <div v-if="quoteRequest.status === 'pending_review'" class="flex items-start gap-3 rounded-2xl bg-ivt-accent-soft p-5">
                            <IconPencilSimple class="mt-0.5 h-5 w-5 flex-none text-ivt-accent" />
                            <p class="text-[13px] leading-relaxed text-ivt-ink-soft">
                                <b class="text-ivt-ink">Ai uitat ceva?</b> Poți
                                <Link :href="route('quote-requests.show', quoteRequest.id)" class="font-semibold text-primary underline decoration-primary/30 underline-offset-2 hover:decoration-primary">edita cererea</Link>
                                cât timp e în așteptare. După publicare, modificările majore trec din nou prin verificare.
                            </p>
                        </div>
                    </aside>
                </div>
            </section>
        </main>

        <SiteFooter />

        <!-- Phones: actions stay within thumb reach, above the tab bar. -->
        <div class="fixed inset-x-3 bottom-[calc(var(--tabbar-h,0px)+0.5rem)] z-30 flex items-center gap-2 rounded-[26px] bg-white/95 p-2 shadow-ivt-deep ring-1 ring-ivt-ink/[0.06] backdrop-blur-xl lg:hidden">
            <Link :href="route('quote-requests.create')" class="pressable flex h-[52px] w-[52px] flex-none items-center justify-center rounded-[20px] border border-ivt-line text-ivt-ink" aria-label="Publică o altă cerere">
                <IconPlus class="h-5 w-5" />
            </Link>
            <Link :href="route('quote-requests.index')" class="pressable flex h-[52px] flex-1 items-center justify-center gap-1.5 rounded-[20px] bg-brand text-[15px] font-semibold text-white shadow-glow-primary">
                Vezi cererile mele <IconCaretRight class="h-4 w-4" />
            </Link>
        </div>
    </div>
</template>
