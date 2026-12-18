<script setup>
import Button from '@/Components/Provider/Ui/Button.vue';
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import Field from '@/Components/Provider/Field.vue';
import { fieldClass } from '@/Composables/useFieldClasses';
import { Link, router, usePage } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import { IconArrowLeft, IconCheckCircle, IconCircleNotch, IconLock, IconWarning } from '@/icons';

const props = defineProps({
    plan: Object,
    vat: Object,
    currentPlanName: String,
    publishedCount: Number,
    // manual = bank transfer confirmed by staff; simulated = pretend card payment, development only.
    billing: { type: Object, default: () => ({ mode: 'manual', bank: {} }) },
    pendingRequest: { type: Object, default: null },
    prices: { type: Object, required: true },
    savedCard: { type: Object, default: null },
});

const switchPeriod = (value) => {
    if (value === props.plan.billing_period || processing.value) return;

    router.get(route('provider.subscription.checkout', props.plan.id), value === 'yearly' ? { perioada: 'anual' } : {}, { replace: true, preserveScroll: true, preserveState: true });
};

const manual = computed(() => props.billing.mode === 'manual');
const bank = computed(() => props.billing.bank ?? {});
const canTransfer = computed(() => !!bank.value.iban);
const requesting = ref(false);

const requestPlan = () => {
    if (requesting.value) return;

    requesting.value = true;
    router.post(route('provider.subscription.pay', props.plan.id), { period: props.plan.billing_period }, {
        onFinish: () => { requesting.value = false; },
    });
};

// Card fields stay in the browser: the payment is simulated, so nothing is sent to the server.
const card = reactive({ name: '', number: '', expiry: '', cvc: '' });
const errors = reactive({ name: '', number: '', expiry: '', cvc: '' });
const processing = ref(false);
let timer = null;

const money = (value) => `${value.toLocaleString('ro-RO', { maximumFractionDigits: 2 })} ${props.plan.currency}`;
const period = computed(() => (props.plan.billing_period === 'yearly' ? 'an' : 'lună'));

const hiddenCount = computed(() => (props.plan.max_listings === null ? 0 : Math.max(0, props.publishedCount - props.plan.max_listings)));

const digits = (value, max) => value.replace(/\D/g, '').slice(0, max);
const formatNumber = (event) => { card.number = digits(event.target.value, 16).replace(/(.{4})(?=.)/g, '$1 '); event.target.value = card.number; };
const formatExpiry = (event) => { card.expiry = digits(event.target.value, 4).replace(/^(\d{2})(?=\d)/, '$1/'); event.target.value = card.expiry; };
const formatCvc = (event) => { card.cvc = digits(event.target.value, 3); event.target.value = card.cvc; };

const fillTestCard = () => {
    Object.assign(card, { name: 'Ion Popescu', number: '4242 4242 4242 4242', expiry: '12/30', cvc: '123' });
    Object.keys(errors).forEach((key) => { errors[key] = ''; });
};

const validate = () => {
    const [month, year] = card.expiry.split('/').map(Number);

    errors.name = card.name.trim() ? '' : 'Introdu numele de pe card.';
    errors.number = digits(card.number, 16).length === 16 ? '' : 'Numărul cardului are 16 cifre.';
    errors.expiry = month >= 1 && month <= 12 && year >= 0 && new Date(2000 + year, month) > new Date() ? '' : 'Data de expirare nu este validă.';
    errors.cvc = card.cvc.length === 3 ? '' : 'CVC-ul are 3 cifre.';

    return !Object.values(errors).some(Boolean);
};

const page = usePage();
const useSaved = ref(!!props.savedCard);
const steps = ['Verificăm cardul', 'Autorizăm plata', 'Activăm planul'];
const step = ref(0);

const stop = () => {
    clearInterval(timer);
    processing.value = false;
    step.value = 0;
};

const pay = () => {
    if (processing.value || (!useSaved.value && !validate())) return;

    processing.value = true;
    step.value = 0;
    // The steps play out before the request, to look like a bank authorisation.
    timer = setInterval(() => {
        step.value += 1;
        if (step.value < steps.length) return;

        clearInterval(timer);
        router.post(route('provider.subscription.pay', props.plan.id), { period: props.plan.billing_period, saved_card: useSaved.value }, {
            preserveScroll: true,
            onFinish: stop,
        });
    }, 650);
};

onBeforeUnmount(() => clearInterval(timer));

/* ---------- the card drawn while typing ---------- */
const flipped = ref(false);
const shown = computed(() => (useSaved.value && props.savedCard
    ? { brand: props.savedCard.brand, number: `•••• •••• •••• ${props.savedCard.last4}`, name: 'Card salvat', expiry: props.savedCard.expires, cvc: '•••' }
    : {
        brand: card.number.startsWith('4') ? 'Visa' : /^(5[1-5]|2[2-7])/.test(card.number) ? 'Mastercard' : 'Card',
        number: (card.number.replace(/\s/g, '') + '•'.repeat(16)).slice(0, 16).replace(/(.{4})(?=.)/g, '$1 '),
        name: card.name.trim() || 'Numele tău',
        expiry: card.expiry || 'LL/AA',
        cvc: card.cvc || '•••',
    }));

/* ---------- copy to clipboard, for the transfer ---------- */
const copied = ref('');
const copy = async (label, value) => {
    try {
        await navigator.clipboard.writeText(String(value));
        copied.value = label;
        setTimeout(() => { if (copied.value === label) copied.value = ''; }, 1500);
    } catch {
        copied.value = '';
    }
};

const transferRows = computed(() => [
    { label: 'Beneficiar', value: bank.value.name },
    { label: 'CUI', value: bank.value.cui },
    { label: 'Banca', value: bank.value.bank },
    { label: 'IBAN', value: bank.value.iban },
    { label: 'Sumă', value: money(props.plan.price), copy: props.plan.price },
    { label: 'Referință', value: props.pendingRequest?.reference },
].filter((row) => row.value));

const fields = [
    { key: 'name', label: 'Numele de pe card', placeholder: 'Ion Popescu', span: 'col-span-2', autocomplete: 'cc-name', input: (e) => { card.name = e.target.value; } },
    { key: 'number', label: 'Numărul cardului', placeholder: '4242 4242 4242 4242', span: 'col-span-2', autocomplete: 'cc-number', inputmode: 'numeric', input: formatNumber },
    { key: 'expiry', label: 'Expiră (LL/AA)', placeholder: '12/30', span: '', autocomplete: 'cc-exp', inputmode: 'numeric', input: formatExpiry },
    { key: 'cvc', label: 'CVC', placeholder: '123', span: '', autocomplete: 'cc-csc', inputmode: 'numeric', input: formatCvc },
];
</script>

<template>
    <ProviderLayout title="Plată abonament">
        <div class="mx-auto max-w-5xl space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('provider.subscription.index')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ivt-ink-soft hover:text-primary">
                    <IconArrowLeft class="h-4 w-4" /> Înapoi la planuri
                </Link>
                <span v-if="!manual" class="inline-flex items-center gap-1.5 rounded-full bg-warning-100 px-3 py-1 text-xs font-semibold text-warning-700">
                    <IconWarning class="h-4 w-4" /> Plată simulată · nu introduce un card real
                </span>
            </div>

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
                <!-- Order: first on phones, beside the payment on wider screens -->
                <aside class="overflow-hidden rounded-3xl bg-white shadow-md shadow-ivt-ink/10 ring-1 ring-ivt-ink/10 lg:sticky lg:top-20 lg:order-2">
                    <div class="bg-brand p-6 text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/70">Comanda ta</p>
                        <p class="mt-2 font-display text-3xl !font-extrabold">Plan {{ plan.name }}</p>
                        <p class="mt-3 flex items-baseline gap-2">
                            <span class="font-display text-5xl !font-extrabold tabular-nums">{{ plan.price.toLocaleString('ro-RO') }}</span>
                            <span class="text-sm font-semibold text-white/80">{{ plan.currency }} / {{ period }}</span>
                        </p>
                    </div>

                    <div class="space-y-5 p-5">
                        <div v-if="prices.yearly" class="grid grid-cols-2 gap-1 rounded-full bg-ivt-paper-2 p-1" role="group" aria-label="Perioada de plată">
                            <button
                                v-for="option in [{ key: 'monthly', label: 'Lunar' }, { key: 'yearly', label: 'Anual' }]"
                                :key="option.key"
                                type="button"
                                :aria-pressed="plan.billing_period === option.key"
                                class="flex items-center justify-center gap-1.5 rounded-full py-2 text-sm font-semibold transition-all"
                                :class="plan.billing_period === option.key ? 'bg-white text-primary shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                                @click="switchPeriod(option.key)"
                            >
                                {{ option.label }}
                                <span v-if="option.key === 'yearly' && prices.savings" class="rounded-full bg-success-100 px-1.5 text-[11px] font-bold text-success-700">-{{ prices.savings }}%</span>
                            </button>
                        </div>

                        <ul class="space-y-2.5">
                            <li v-for="feature in plan.features" :key="feature" class="flex items-start gap-2.5 text-sm text-ivt-ink-soft">
                                <IconCheckCircle class="mt-0.5 h-4 w-4 flex-none text-primary" />
                                <span class="min-w-0 break-words">{{ feature }}</span>
                            </li>
                        </ul>

                        <dl class="space-y-2 border-t border-dashed border-ivt-line pt-4 text-sm tabular-nums text-ivt-ink-soft">
                            <div class="flex justify-between gap-3"><dt>Fără TVA</dt><dd>{{ money(plan.price - vat.amount) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>TVA {{ vat.rate }}%</dt><dd>{{ money(vat.amount) }}</dd></div>
                            <div class="flex justify-between gap-3 text-lg font-bold text-ivt-ink"><dt>Total</dt><dd>{{ money(plan.price) }}</dd></div>
                        </dl>

                        <p class="text-xs text-ivt-ink-faint">Înlocuiește planul {{ currentPlanName }} imediat după {{ manual ? 'confirmarea plății' : 'plată' }}.</p>
                        <p v-if="hiddenCount" class="rounded-xl bg-warning-50 px-3 py-2 text-xs text-warning-700">
                            Atenție: acest plan permite {{ plan.max_listings }} anunțuri, deci {{ hiddenCount }} dintre cele publicate vor fi ascunse de pe site.
                        </p>
                    </div>
                </aside>

                <!-- Bank transfer -->
                <section v-if="manual" class="rounded-3xl bg-white p-5 shadow-md shadow-ivt-ink/10 ring-1 ring-ivt-ink/10 sm:p-7">
                    <ol class="grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                        <li v-for="(label, index) in ['Trimiți cererea', 'Faci transferul', 'Activăm planul']" :key="label">
                            <span class="block h-1.5 rounded-full" :class="index <= (pendingRequest ? 1 : 0) ? 'bg-brand' : 'bg-ivt-paper-3'" />
                            <span class="mt-2 block" :class="index <= (pendingRequest ? 1 : 0) ? 'text-primary' : 'text-ivt-ink-faint'">{{ label }}</span>
                        </li>
                    </ol>

                    <p class="mt-6 font-display text-xl text-ivt-ink">Plată prin transfer bancar</p>
                    <p class="mt-1 text-sm text-ivt-ink-soft">Apasă pe un rând ca să îl copiezi în aplicația băncii.</p>

                    <ul v-if="canTransfer" class="mt-4 space-y-2">
                        <li v-for="row in transferRows" :key="row.label">
                            <button type="button" class="group flex w-full items-center justify-between gap-4 rounded-2xl bg-ivt-paper-2/70 px-4 py-3 text-left transition-colors hover:bg-ivt-sand" @click="copy(row.label, row.copy ?? row.value)">
                                <span class="min-w-0">
                                    <span class="block text-xs text-ivt-ink-soft">{{ row.label }}</span>
                                    <span class="block break-all text-sm font-semibold tabular-nums text-ivt-ink">{{ row.value }}</span>
                                </span>
                                <span class="flex-none text-xs font-bold" :class="copied === row.label ? 'text-success-700' : 'text-primary'" aria-live="polite">{{ copied === row.label ? '✓ Copiat' : 'Copiază' }}</span>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="mt-4 rounded-2xl bg-warning-50 px-4 py-3 text-sm text-warning-700">
                        Datele contului bancar nu sunt încă completate. Încearcă din nou puțin mai târziu sau scrie-ne.
                    </p>

                    <p v-if="pendingRequest" class="mt-4 rounded-2xl bg-primary/10 px-4 py-3 text-sm text-ivt-ink">Cererea este trimisă. Așteptăm transferul cu referința <b>{{ pendingRequest.reference }}</b>.</p>
                    <p v-else class="mt-3 text-xs text-ivt-ink-faint">Referința pentru transfer o primești după ce trimiți cererea.</p>

                    <Button v-if="!pendingRequest" size="lg" block class="mt-5" :loading="requesting" :disabled="!canTransfer" @click="requestPlan">
                        Trimite cererea pentru planul {{ plan.name }}
                    </Button>
                    <Button v-else variant="outline" size="lg" block class="mt-5" :href="route('provider.subscription.index')">Vezi starea cererii</Button>
                </section>

                <!-- Card -->
                <form v-else class="rounded-3xl bg-white p-5 shadow-md shadow-ivt-ink/10 ring-1 ring-ivt-ink/10 sm:p-7" novalidate @submit.prevent="pay">
                    <div class="mx-auto w-full max-w-sm [perspective:1200px]" aria-hidden="true">
                        <div class="relative aspect-[1.6/1] transition-transform duration-500 [transform-style:preserve-3d]" :class="flipped && !useSaved && '[transform:rotateY(180deg)]'">
                            <div class="absolute inset-0 flex flex-col justify-between overflow-hidden rounded-3xl bg-brand p-5 text-white shadow-xl shadow-primary/30 [backface-visibility:hidden]">
                                <span class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-white/15 blur-2xl" />
                                <div class="relative flex items-center justify-between">
                                    <span class="h-8 w-11 rounded-lg bg-white/30" />
                                    <span class="text-xl font-bold italic">{{ shown.brand }}</span>
                                </div>
                                <p class="relative text-lg font-semibold tabular-nums tracking-[0.12em] sm:text-xl">{{ shown.number }}</p>
                                <div class="relative flex items-end justify-between gap-3 text-sm">
                                    <span class="min-w-0 truncate font-semibold uppercase">{{ shown.name }}</span>
                                    <span class="flex-none tabular-nums">{{ shown.expiry }}</span>
                                </div>
                            </div>
                            <div class="absolute inset-0 overflow-hidden rounded-3xl bg-primary-deep text-white shadow-xl [backface-visibility:hidden] [transform:rotateY(180deg)]">
                                <div class="mt-6 h-11 bg-ivt-ink" />
                                <div class="mx-5 mt-5 flex items-center justify-end rounded-lg bg-white px-4 py-2 text-lg font-bold tabular-nums tracking-widest text-ivt-ink">{{ shown.cvc }}</div>
                                <p class="mx-5 mt-2 text-right text-xs text-white/60">CVC</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="savedCard" class="mt-6 grid gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Cu ce card plătești">
                        <button
                            v-for="option in [{ saved: true, title: `${savedCard.brand} •••• ${savedCard.last4}`, hint: 'Cardul salvat' }, { saved: false, title: 'Alt card', hint: 'Completează datele' }]"
                            :key="String(option.saved)"
                            type="button"
                            role="radio"
                            :aria-checked="useSaved === option.saved"
                            :disabled="processing"
                            class="rounded-2xl border-2 px-4 py-3 text-left transition-colors"
                            :class="useSaved === option.saved ? 'border-primary bg-primary/5' : 'border-ivt-line hover:border-primary/40'"
                            @click="useSaved = option.saved"
                        >
                            <span class="block text-sm font-semibold text-ivt-ink">{{ option.title }}</span>
                            <span class="block text-xs text-ivt-ink-soft">{{ option.hint }}</span>
                        </button>
                    </div>

                    <div v-if="!useSaved" class="mt-6">
                        <button type="button" class="text-sm font-semibold text-primary hover:underline" :disabled="processing" @click="fillTestCard">Completează card de test</button>
                        <div class="mt-3 grid grid-cols-2 gap-4">
                            <Field v-for="field in fields" :key="field.key" :label="field.label" :for="`card-${field.key}`" :error="errors[field.key]" :class="field.span">
                                <input
                                    :id="`card-${field.key}`"
                                    :value="card[field.key]"
                                    :placeholder="field.placeholder"
                                    :autocomplete="field.autocomplete"
                                    :inputmode="field.inputmode"
                                    :disabled="processing"
                                    :aria-invalid="!!errors[field.key]"
                                    :class="[fieldClass, 'tabular-nums']"
                                    @input="field.input"
                                    @focus="flipped = field.key === 'cvc'"
                                    @blur="flipped = false"
                                />
                            </Field>
                        </div>
                    </div>

                    <p v-if="page.props.errors?.card" class="mt-4 rounded-xl bg-danger-50 px-4 py-3 text-sm text-danger-700" role="alert">{{ page.props.errors.card }}</p>

                    <ol v-if="processing" class="mt-6 space-y-3 rounded-2xl bg-ivt-paper-2/70 p-4" aria-live="polite">
                        <li v-for="(label, index) in steps" :key="label" class="flex items-center gap-3 text-sm font-semibold" :class="index > step ? 'text-ivt-ink-faint' : 'text-ivt-ink'">
                            <IconCheckCircle v-if="index < step" class="h-5 w-5 text-success-600" />
                            <IconCircleNotch v-else-if="index === step" class="h-5 w-5 animate-spin text-primary" />
                            <span v-else class="h-5 w-5 rounded-full border-2 border-ivt-line" />
                            {{ label }}
                        </li>
                    </ol>

                    <Button size="lg" block type="submit" :disabled="processing" class="mt-6">
                        <IconLock v-if="!processing" class="h-4 w-4" />
                        {{ processing ? 'Se procesează plata…' : `Plătește ${money(plan.price)}` }}
                    </Button>
                </form>
            </div>
        </div>
    </ProviderLayout>
</template>
