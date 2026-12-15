<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import {
    IconBolt,
    IconCheck,
    IconCircleNotch,
    IconDownloadSimple,
    IconFileText,
    IconImage,
    IconStack,
    IconVideoCamera,
    IconWarning,
} from '@/icons';

const props = defineProps({
    currentPlanId: Number,
    subscription: Object,
    usage: Object,
    plans: Array,
    invoices: Array,
    // A paid plan asked for and waiting for its bank transfer to be confirmed.
    pendingRequest: { type: Object, default: null },
    bank: { type: Object, default: () => ({}) },
});

// Plans with a yearly price can be paid by the year; the page shows one period at a time.
const yearlyAvailable = computed(() => props.plans.some((plan) => plan.yearly_price));
const period = ref(props.subscription?.billing_period === 'yearly' && yearlyAvailable.value ? 'yearly' : 'monthly');
const yearly = computed(() => period.value === 'yearly');
const bestSavings = computed(() => Math.max(0, ...props.plans.map((plan) => plan.yearly_savings_percent ?? 0)));

// The price shown for the chosen period; plans without a yearly price stay monthly.
const shownPrice = (plan) => (yearly.value && plan.yearly_price ? plan.yearly_price : plan.price);
const shownPeriod = (plan) => (yearly.value && plan.yearly_price ? 'an' : 'lună');
// The plan the provider is on, for the period shown.
const isCurrent = (plan) => plan.id === props.currentPlanId
    && (plan.price === 0 || (props.subscription?.billing_period === 'yearly') === (yearly.value && !!plan.yearly_price));

const cancelOpen = ref(false);
const canceling = ref(false);
const cancelRequest = () => {
    canceling.value = true;
    router.delete(route('provider.subscription.request.cancel', props.pendingRequest.id), {
        preserveScroll: true,
        onFinish: () => { canceling.value = false; cancelOpen.value = false; },
    });
};

const form = useForm({ subscription_plan_id: null });
const planToConfirm = ref(null);

// Missing when the provider is still on a plan the admin has since switched off.
const currentPlan = computed(() => props.plans.find((plan) => plan.id === props.currentPlanId));

const choose = (plan) => {
    if (isCurrent(plan)) return;

    // Paid plans are confirmed on the payment page; only the free one needs a dialog.
    if (plan.price > 0) {
        router.visit(route('provider.subscription.checkout', plan.id), { data: yearly.value && plan.yearly_price ? { perioada: 'anual' } : {} });
        return;
    }

    planToConfirm.value = plan;
};

const confirmChoose = () => {
    const plan = planToConfirm.value;
    form.transform(() => ({ subscription_plan_id: plan.id })).put(route('provider.subscription.update'), {
        preserveScroll: true,
        onFinish: () => { planToConfirm.value = null; },
    });
};

const count = (value, one, many) => {
    const tail = value % 100;

    if (value === 1) return `1 ${one}`;

    return `${value} ${value === 0 || (tail >= 1 && tail <= 19) ? '' : 'de '}${many}`;
};

const money = (value, currency) => `${value.toLocaleString('ro-RO')} ${currency}`;

const confirmMessage = computed(() => {
    const plan = planToConfirm.value;
    if (!plan) return '';

    const over = plan.max_listings === null ? 0 : props.usage.published - plan.max_listings;
    const warning = over > 0 ? ` Atenție: ${count(over, 'anunț publicat va fi ascuns', 'anunțuri publicate vor fi ascunse')} de pe site.` : '';

    return `Treci pe planul ${plan.name} (gratuit).${warning}`;
});

const statusLabel = computed(() => ({ active: 'Activ', past_due: 'Plată restantă' }[props.subscription?.status] ?? 'Activ'));

const listingLimit = computed(() => currentPlan.value?.max_listings ?? null);
const listingShare = computed(() => {
    if (listingLimit.value === null) return 100;

    return listingLimit.value ? Math.min(100, Math.round((props.usage.published / listingLimit.value) * 100)) : 100;
});

// For the limits, null means unlimited.
const limits = (plan) => [
    { label: 'Anunțuri', value: plan.max_listings, icon: IconStack },
    { label: 'Fotografii / anunț', value: plan.max_photos_per_listing, icon: IconImage },
    { label: 'Video / anunț', value: plan.max_videos_per_listing, icon: IconVideoCamera },
];

const invoiceStatusMeta = {
    paid: { label: 'Plătită', class: 'bg-success-50 text-success-600' },
    pending: { label: 'În așteptare', class: 'bg-warning-50 text-warning-600' },
    failed: { label: 'Eșuată', class: 'bg-danger-50 text-danger-600' },
    refunded: { label: 'Rambursată', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};
</script>

<template>
    <ProviderLayout title="Abonament & facturi">
        <div class="space-y-8">
            <!-- Waiting for the transfer -->
            <section v-if="pendingRequest" class="rounded-2xl border border-primary/30 bg-primary/5 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-primary">Cerere în așteptare</p>
                        <h3 class="mt-1 font-display text-xl text-ivt-ink">Planul {{ pendingRequest.plan_name }}{{ pendingRequest.billing_period === 'yearly' ? ' (anual)' : '' }} pornește după confirmarea transferului</h3>
                    </div>
                    <button type="button" class="text-sm font-semibold text-ivt-ink-soft hover:text-danger-600" @click="cancelOpen = true">Anulează cererea</button>
                </div>

                <dl class="mt-4 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                    <div class="flex justify-between gap-3"><dt class="text-ivt-ink-soft">Sumă</dt><dd class="font-semibold tabular-nums text-ivt-ink">{{ money(pendingRequest.amount, pendingRequest.currency) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ivt-ink-soft">Referință în transfer</dt><dd class="font-semibold text-ivt-ink">{{ pendingRequest.reference }}</dd></div>
                    <div v-if="bank.name" class="flex justify-between gap-3"><dt class="text-ivt-ink-soft">Beneficiar</dt><dd class="text-right font-semibold text-ivt-ink">{{ bank.name }}</dd></div>
                    <div v-if="bank.bank" class="flex justify-between gap-3"><dt class="text-ivt-ink-soft">Banca</dt><dd class="text-right font-semibold text-ivt-ink">{{ bank.bank }}</dd></div>
                    <div v-if="bank.iban" class="flex justify-between gap-3 sm:col-span-2"><dt class="text-ivt-ink-soft">IBAN</dt><dd class="break-all text-right font-semibold tabular-nums text-ivt-ink">{{ bank.iban }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-ivt-ink-soft">Cerută la {{ pendingRequest.requested_at }}. Până atunci rămâi pe planul curent.</p>
            </section>

            <ConfirmDialog
                v-model:show="cancelOpen"
                title="Anulezi cererea?"
                message="Dacă ai făcut deja transferul, scrie-ne înainte să anulezi."
                confirm-label="Anulează cererea"
                cancel-label="Păstrează"
                :processing="canceling"
                @confirm="cancelRequest"
            />

            <!-- Current plan -->
            <section v-if="currentPlan" class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-6 text-ivt-on-dark sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-violet/30 blur-3xl"></div>
                <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:items-center">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-ivt-on-dark-dim">Planul tău</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <h2 class="font-display text-3xl font-semibold tracking-tight text-white sm:text-4xl">{{ currentPlan.name }}</h2>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">
                                <span class="h-1.5 w-1.5 rounded-full" :class="subscription?.status === 'past_due' ? 'bg-warning-400' : 'bg-success-400'"></span>
                                {{ statusLabel }}{{ subscription?.billing_period === 'yearly' ? ' · anual' : '' }}
                            </span>
                        </div>
                        <p class="mt-3 text-sm text-ivt-on-dark-dim">
                            <template v-if="subscription?.ends_at">
                                Expiră la <span class="font-semibold text-white">{{ subscription.ends_at }}</span>
                                · {{ subscription.days_left === 0 ? 'astăzi' : `${count(subscription.days_left, 'zi rămasă', 'zile rămase')}` }}
                            </template>
                            <template v-else>Fără dată de expirare.</template>
                        </p>
                    </div>

                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm text-ivt-on-dark-dim">Anunțuri publicate</p>
                            <p class="font-display text-2xl font-semibold tabular-nums text-white">
                                {{ usage.published }}<span class="text-base text-ivt-on-dark-dim"> / {{ listingLimit ?? '∞' }}</span>
                            </p>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/10">
                            <div class="h-full rounded-full bg-primary-bright transition-all duration-500" :style="{ width: listingShare + '%' }"></div>
                        </div>
                        <Link :href="route('provider.listings.index')" class="mt-3 inline-block text-xs font-semibold text-ivt-on-dark-dim hover:text-white">
                            Vezi anunțurile
                        </Link>
                    </div>
                </div>
            </section>

            <div v-if="usage.hidden" class="flex gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 text-sm text-warning-700">
                <IconWarning class="mt-0.5 h-5 w-5 flex-none" />
                <p>{{ count(usage.hidden, 'anunț publicat este ascuns', 'anunțuri publicate sunt ascunse') }} pentru că depășești limita planului. Alege un plan mai mare ca să revină pe site.</p>
            </div>

            <!-- Plans -->
            <section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h3 class="font-display text-xl text-ivt-ink">Alege planul potrivit</h3>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Poți schimba planul oricând.</p>
                    </div>

                    <div v-if="yearlyAvailable" role="group" aria-label="Perioada de plată" class="inline-flex rounded-full bg-ivt-paper-2 p-1 text-sm font-semibold">
                        <button type="button" :aria-pressed="!yearly" class="rounded-full px-4 py-1.5 transition-colors" :class="!yearly ? 'bg-white text-ivt-ink shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'" @click="period = 'monthly'">Lunar</button>
                        <button type="button" :aria-pressed="yearly" class="inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 transition-colors" :class="yearly ? 'bg-white text-ivt-ink shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'" @click="period = 'yearly'">
                            Anual
                            <span v-if="bestSavings" class="rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-bold text-success-600">-{{ bestSavings }}%</span>
                        </button>
                    </div>
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-3">
                    <article
                        v-for="plan in plans"
                        :key="plan.id"
                        class="relative flex flex-col rounded-2xl border bg-white p-6 transition-all duration-200"
                        :class="isCurrent(plan)
                            ? 'border-primary ring-4 ring-primary/10'
                            : plan.is_highlighted
                                ? 'border-primary/40 shadow-glow-primary hover:-translate-y-1'
                                : 'border-ivt-line shadow-ivt-soft hover:-translate-y-1 hover:border-primary/30'"
                    >
                        <span
                            v-if="isCurrent(plan) || plan.is_highlighted"
                            class="absolute -top-3 left-6 rounded-full px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white"
                            :class="isCurrent(plan) ? 'bg-ivt-ink' : 'bg-brand'"
                        >
                            {{ isCurrent(plan) ? 'Planul curent' : 'Recomandat' }}
                        </span>

                        <h4 class="font-display text-xl font-medium text-ivt-ink">{{ plan.name }}</h4>
                        <p class="mt-1 min-h-10 text-[13px] text-ivt-ink-soft">{{ plan.description }}</p>

                        <p class="mt-4 flex flex-wrap items-baseline gap-1.5">
                            <b class="font-display text-[40px] font-bold leading-none tabular-nums tracking-tight text-ivt-ink">{{ shownPrice(plan).toLocaleString('ro-RO') }}</b>
                            <span class="text-[13px] font-semibold text-ivt-ink-faint">{{ plan.currency }} / {{ shownPeriod(plan) }}</span>
                            <span v-if="yearly && plan.yearly_price && plan.yearly_savings_percent" class="rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-bold text-success-600">economisești {{ plan.yearly_savings_percent }}%</span>
                        </p>

                        <dl class="mt-5 grid grid-cols-3 gap-2">
                            <div v-for="limit in limits(plan)" :key="limit.label" class="flex flex-col items-center rounded-2xl bg-ivt-paper-2/60 px-2 py-3 text-center">
                                <component :is="limit.icon" class="h-4 w-4 text-primary" />
                                <dd class="mt-1.5 text-xl font-bold tabular-nums text-ivt-ink" :aria-label="limit.value === null ? 'Nelimitat' : undefined">{{ limit.value ?? '∞' }}</dd>
                                <dt class="text-[11px] leading-tight text-ivt-ink-faint">{{ limit.label }}</dt>
                            </div>
                        </dl>

                        <p v-if="plan.allows_featured_placement" class="mt-3 flex items-center gap-2 text-xs font-semibold text-primary">
                            <IconBolt class="h-4 w-4 flex-none" /> Poziționare prioritară în căutare
                        </p>

                        <ul class="mb-6 mt-5 flex-1 space-y-3 border-t border-ivt-line pt-5">
                            <li v-for="feature in plan.features" :key="feature" class="flex items-start gap-2.5 text-sm text-ivt-ink-soft">
                                <span class="mt-0.5 flex h-4 w-4 flex-none items-center justify-center rounded-full bg-primary/10 text-primary">
                                    <IconCheck class="h-2.5 w-2.5" stroke-width="3" />
                                </span>
                                <span class="min-w-0 break-words">{{ feature }}</span>
                            </li>
                        </ul>

                        <button
                            type="button"
                            :disabled="isCurrent(plan) || form.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-full px-4 py-3 text-sm font-semibold transition-colors"
                            :class="isCurrent(plan)
                                ? 'cursor-default bg-ivt-paper-2 text-ivt-ink-soft'
                                : 'bg-primary text-white hover:bg-primary-bright disabled:opacity-60'"
                            @click="choose(plan)"
                        >
                            <IconCircleNotch v-if="form.processing && planToConfirm?.id === plan.id" class="h-4 w-4 animate-spin" />
                            {{ isCurrent(plan) ? 'Plan activ' : `Alege ${plan.name}` }}
                        </button>
                    </article>
                </div>

                <p class="mt-4 text-xs text-ivt-ink-faint">
                    Planurile plătite se activează după ce confirmăm plata prin transfer bancar. Prețurile includ TVA.
                </p>
            </section>

            <!-- Invoices -->
            <section class="overflow-hidden rounded-2xl border border-ivt-line bg-white shadow-sm shadow-ivt-ink/5">
                <div class="flex items-center justify-between gap-3 border-b border-ivt-line px-5 py-4 sm:px-6">
                    <h3 class="font-display text-lg text-ivt-ink">Facturi</h3>
                    <span class="text-[13px] tabular-nums text-ivt-ink-faint">{{ count(invoices.length, 'factură', 'facturi') }}</span>
                </div>

                <ul v-if="invoices.length" class="divide-y divide-ivt-line">
                    <li v-for="invoice in invoices" :key="invoice.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-ivt-paper-2/40 sm:px-6">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-primary">
                                <IconFileText class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ivt-ink">{{ invoice.number }}</p>
                                <p class="text-xs tabular-nums text-ivt-ink-soft">{{ invoice.issued_at }}</p>
                            </div>
                        </div>
                        <div class="ml-auto flex items-center gap-4">
                            <span class="text-sm font-semibold tabular-nums text-ivt-ink">{{ money(invoice.amount, invoice.currency) }}</span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="invoiceStatusMeta[invoice.status]?.class">
                                {{ invoiceStatusMeta[invoice.status]?.label ?? invoice.status }}
                            </span>
                            <a
                                :href="invoice.download_url"
                                target="_blank"
                                rel="noopener"
                                :aria-label="`Descarcă factura ${invoice.number}`"
                                title="Descarcă"
                                class="flex h-9 w-9 items-center justify-center rounded-full border border-ivt-line text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary"
                            >
                                <IconDownloadSimple class="h-4 w-4" />
                            </a>
                        </div>
                    </li>
                </ul>
                <p v-else class="px-5 py-10 text-center text-sm text-ivt-ink-soft">Nu există facturi încă.</p>
            </section>
        </div>

        <ConfirmDialog
            :show="!!planToConfirm"
            @update:show="(v) => !v && (planToConfirm = null)"
            title="Schimbi planul de abonament?"
            :message="confirmMessage"
            confirm-label="Confirmă"
            variant="primary"
            :processing="form.processing"
            @confirm="confirmChoose"
        />
    </ProviderLayout>
</template>
