<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import { IconCheck, IconCircleNotch, IconWarning } from '@/icons';

const props = defineProps({
    plan: Object,
    vat: Object,
    currentPlanName: String,
    publishedCount: Number,
    // manual = bank transfer confirmed by staff; simulated = pretend card payment, development only.
    billing: { type: Object, default: () => ({ mode: 'manual', bank: {} }) },
    pendingRequest: { type: Object, default: null },
});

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

const pay = () => {
    if (processing.value || !validate()) return;

    processing.value = true;
    // A short wait, to look like a bank authorisation.
    timer = setTimeout(() => {
        router.post(route('provider.subscription.pay', props.plan.id), { period: props.plan.billing_period }, {
            onFinish: () => { processing.value = false; },
        });
    }, 1200);
};

onBeforeUnmount(() => clearTimeout(timer));

const fields = [
    { key: 'name', label: 'Numele de pe card', placeholder: 'Ion Popescu', span: 'col-span-2', autocomplete: 'cc-name', input: (e) => { card.name = e.target.value; } },
    { key: 'number', label: 'Numărul cardului', placeholder: '4242 4242 4242 4242', span: 'col-span-2', autocomplete: 'cc-number', inputmode: 'numeric', input: formatNumber },
    { key: 'expiry', label: 'Expiră (LL/AA)', placeholder: '12/30', span: '', autocomplete: 'cc-exp', inputmode: 'numeric', input: formatExpiry },
    { key: 'cvc', label: 'CVC', placeholder: '123', span: '', autocomplete: 'cc-csc', inputmode: 'numeric', input: formatCvc },
];
</script>

<template>
    <ProviderLayout title="Plată abonament">
        <div class="mx-auto max-w-4xl space-y-5">
            <Link :href="route('provider.subscription.index')" class="inline-block text-sm font-semibold text-ivt-ink-soft hover:text-primary">
                ← Înapoi la planuri
            </Link>

            <div v-if="!manual" class="flex gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 text-sm text-warning-700">
                <IconWarning class="mt-0.5 h-5 w-5 flex-none" />
                <p>Plată simulată, pentru testare: nu se retrage niciun ban. Nu introduce datele unui card real.</p>
            </div>

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
                <section v-if="manual" class="rounded-3xl border border-ivt-line bg-white p-6 shadow-ivt-soft sm:p-8">
                    <h2 class="font-display text-xl text-ivt-ink">Plată prin transfer bancar</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ivt-ink-soft">
                        Trimite cererea, apoi fă transferul cu referința primită. Planul pornește imediat ce vedem banii în cont, iar factura apare în pagina de abonament.
                    </p>

                    <dl v-if="canTransfer" class="mt-5 divide-y divide-ivt-line rounded-2xl border border-ivt-line text-sm">
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-ivt-ink-soft">Beneficiar</dt><dd class="text-right font-semibold text-ivt-ink">{{ bank.name }}</dd></div>
                        <div v-if="bank.cui" class="flex justify-between gap-4 px-4 py-3"><dt class="text-ivt-ink-soft">CUI</dt><dd class="text-right font-semibold text-ivt-ink">{{ bank.cui }}</dd></div>
                        <div v-if="bank.bank" class="flex justify-between gap-4 px-4 py-3"><dt class="text-ivt-ink-soft">Banca</dt><dd class="text-right font-semibold text-ivt-ink">{{ bank.bank }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-ivt-ink-soft">IBAN</dt><dd class="break-all text-right font-semibold tabular-nums text-ivt-ink">{{ bank.iban }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-ivt-ink-soft">Sumă</dt><dd class="text-right font-semibold tabular-nums text-ivt-ink">{{ money(plan.price) }}</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-3">
                            <dt class="text-ivt-ink-soft">Referință</dt>
                            <dd class="text-right font-semibold text-ivt-ink">{{ pendingRequest?.reference ?? 'o primești după ce trimiți cererea' }}</dd>
                        </div>
                    </dl>
                    <p v-else class="mt-5 rounded-2xl bg-warning-50 px-4 py-3 text-sm text-warning-700">
                        Datele contului bancar nu sunt încă completate. Încearcă din nou puțin mai târziu sau scrie-ne.
                    </p>

                    <p v-if="pendingRequest" class="mt-4 rounded-2xl bg-primary/10 px-4 py-3 text-sm text-ivt-ink">
                        Cererea este trimisă. Așteptăm transferul cu referința <b>{{ pendingRequest.reference }}</b>.
                    </p>

                    <button
                        v-if="!pendingRequest"
                        type="button"
                        :disabled="requesting || !canTransfer"
                        class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full bg-primary px-4 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-primary-bright disabled:opacity-60"
                        @click="requestPlan"
                    >
                        <IconCircleNotch v-if="requesting" class="h-4 w-4 animate-spin" />
                        Trimite cererea pentru planul {{ plan.name }}{{ plan.billing_period === 'yearly' ? ' (anual)' : '' }}
                    </button>
                    <Link v-else :href="route('provider.subscription.index')" class="mt-6 inline-flex w-full items-center justify-center rounded-full border border-ivt-line px-4 py-3.5 text-sm font-semibold text-ivt-ink hover:border-primary/40 hover:text-primary">
                        Vezi starea cererii
                    </Link>
                </section>

                <form v-else class="rounded-3xl border border-ivt-line bg-white p-6 shadow-ivt-soft sm:p-8" novalidate @submit.prevent="pay">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display text-xl text-ivt-ink">Date de plată</h2>
                        <button type="button" class="text-xs font-semibold text-primary hover:underline" :disabled="processing" @click="fillTestCard">
                            Completează card de test
                        </button>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-4">
                        <label v-for="field in fields" :key="field.key" class="block" :class="field.span">
                            <span class="text-[13px] font-semibold text-ivt-ink-soft">{{ field.label }}</span>
                            <input
                                :value="card[field.key]"
                                :placeholder="field.placeholder"
                                :autocomplete="field.autocomplete"
                                :inputmode="field.inputmode"
                                :disabled="processing"
                                :aria-invalid="!!errors[field.key]"
                                class="mt-1.5 w-full rounded-xl border-ivt-line px-4 py-3 text-sm tabular-nums text-ivt-ink focus:border-primary focus:ring-4 focus:ring-primary/10"
                                @input="field.input"
                            />
                            <span v-if="errors[field.key]" class="mt-1 block text-xs text-danger-600">{{ errors[field.key] }}</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="processing"
                        class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-full bg-primary px-4 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-primary-bright disabled:opacity-60"
                    >
                        <IconCircleNotch v-if="processing" class="h-4 w-4 animate-spin" />
                        {{ processing ? 'Se procesează plata…' : `Plătește ${money(plan.price)}` }}
                    </button>
                </form>

                <aside class="rounded-3xl border border-ivt-line bg-white p-6 shadow-ivt-soft">
                    <p class="text-xs font-semibold uppercase tracking-widest text-ivt-ink-faint">Comanda ta</p>
                    <h3 class="mt-2 font-display text-2xl text-ivt-ink">Plan {{ plan.name }}<span v-if="plan.billing_period === 'yearly'" class="text-ivt-ink-soft"> · anual</span></h3>
                    <p class="text-[13px] text-ivt-ink-soft">Înlocuiește planul {{ currentPlanName }} imediat după {{ manual ? 'confirmarea plății' : 'plată' }}.</p>

                    <ul class="mt-4 space-y-2.5">
                        <li v-for="feature in plan.features" :key="feature" class="flex items-start gap-2.5 text-sm text-ivt-ink-soft">
                            <IconCheck class="mt-0.5 h-4 w-4 flex-none text-primary" />
                            <span class="min-w-0 break-words">{{ feature }}</span>
                        </li>
                    </ul>

                    <dl class="mt-5 space-y-2 border-t border-ivt-line pt-4 text-sm tabular-nums text-ivt-ink-soft">
                        <div class="flex justify-between gap-3"><dt>Fără TVA</dt><dd>{{ money(plan.price - vat.amount) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>TVA {{ vat.rate }}%</dt><dd>{{ money(vat.amount) }}</dd></div>
                        <div class="flex justify-between gap-3 text-base font-bold text-ivt-ink">
                            <dt>Total / {{ period }}</dt>
                            <dd>{{ money(plan.price) }}</dd>
                        </div>
                    </dl>

                    <p v-if="hiddenCount" class="mt-4 rounded-xl bg-warning-50 px-3 py-2 text-xs text-warning-700">
                        Atenție: acest plan permite {{ plan.max_listings }} anunțuri, deci {{ hiddenCount }} dintre cele publicate vor fi ascunse de pe site.
                    </p>
                </aside>
            </div>
        </div>
    </ProviderLayout>
</template>
