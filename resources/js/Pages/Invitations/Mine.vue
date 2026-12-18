<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import Card from '@/Components/Invitations/Card.vue';
import { placeLabel } from '@/Components/Invitations/fields';
import ShareSheet from '@/Components/Planning/ShareSheet.vue';
import { priceLabel } from '@/Components/Invitations/samples';
import { copyText, nativeShare } from '@/Composables/useShareLink';
import { IconArrowRight, IconCalendarDays, IconCheck, IconClock, IconEnvelope, IconMapPin, IconPencilSimple, IconShare, IconSparkle, IconUsersGroup } from '@/icons';

const props = defineProps({
    design: { type: Object, default: null },
    invitation: { type: Object, default: null },
    owned: { type: Boolean, default: false },
    activeDesign: { type: String, default: null },
    order: { type: Object, default: null },
    bank: { type: Object, default: () => ({}) },
    link: { type: String, default: null },
    qr: { type: String, default: null },
    hasInvoice: { type: Boolean, default: false },
});

const busy = ref(false);
const options = { preserveScroll: true, onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } };
const buy = () => router.post(route('my-invitation.order'), {}, options);
const cancel = () => router.delete(route('my-invitation.cancel'), options);

const sharing = ref(null);
const share = async () => {
    const data = { title: props.invitation.title, text: `Ai o invitație: ${props.invitation.title}`, url: props.link };
    if (!await nativeShare(data)) sharing.value = data;
};
const copied = ref(false);
const copy = async () => {
    await copyText(props.link);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
};

const box = 'rounded-[28px] bg-white p-5 shadow-ivt-soft sm:p-6';

const status = computed(() => {
    if (props.owned) return { label: 'Activă', tone: 'bg-success-50 text-success-700', dot: 'bg-success-600' };
    if (props.order?.status === 'pending') return { label: 'Așteptăm plata', tone: 'bg-warning-50 text-warning-700', dot: 'bg-warning-500' };

    return { label: 'Ciornă', tone: 'bg-white/90 text-ivt-ink', dot: 'bg-ivt-ink-faint' };
});

// Where the client is: written, paid, sent.
const steps = computed(() => [
    { label: 'Personalizată', done: true },
    { label: 'Activată', done: props.owned },
    { label: 'De trimis', done: false },
]);
const current = computed(() => steps.value.findIndex((step) => !step.done));

// What the guests will read, to check at a glance.
const details = computed(() => {
    const { date, date_label: day, locations = [], venue, address } = props.invitation ?? {};
    const places = locations.length ? locations : (venue || address ? [{ kind: 'party', name: venue, address }] : []);

    return [
        { key: 'date', icon: IconCalendarDays, label: 'Data', value: date ? day : null },
        ...(places.length ? places : [{ kind: 'none' }]).map((place) => ({
            key: place.kind,
            icon: IconMapPin,
            label: place.kind === 'none' ? 'Locația' : placeLabel(place.kind, props.design.event_type),
            value: [place.name || place.address, place.time && `ora ${place.time}`].filter(Boolean).join(' · ') || null,
        })),
    ];
});
</script>

<template>
    <ClientLayout title="Invitația mea" full-bleed>
        <section class="relative isolate overflow-hidden bg-gradient-to-br from-ivt-ink via-primary-deep to-primary text-white">
            <span class="pointer-events-none absolute -left-24 -top-24 -z-10 h-72 w-72 rounded-full bg-primary-bright/40 blur-3xl animate-float-slow" aria-hidden="true" />
            <span class="pointer-events-none absolute -bottom-32 right-0 -z-10 h-80 w-80 rounded-full bg-ivt-blue/40 blur-3xl animate-float-slower" aria-hidden="true" />

            <div class="mx-auto max-w-[1600px] px-5 pb-16 pt-8 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="font-display text-[30px] font-extrabold leading-tight tracking-tight !text-white sm:text-[38px]">Invitația mea</h1>
                    <span v-if="design" class="flex items-center gap-2 rounded-full px-3.5 py-1.5 text-[12px] font-bold" :class="status.tone"><span class="h-2 w-2 rounded-full" :class="status.dot" /> {{ status.label }}</span>
                </div>
                <p v-if="design" class="mt-1 text-[14px] text-white/75">{{ invitation.title }} · model „{{ design.name }}”</p>

                <ol v-if="design" class="mt-6 flex max-w-md items-start" aria-label="Pașii invitației">
                    <li v-for="(step, i) in steps" :key="step.label" class="relative flex flex-1 flex-col items-center gap-1.5 text-center" :aria-current="i === current ? 'step' : undefined">
                        <span v-if="i" class="absolute right-1/2 top-4 h-0.5 w-full" :class="steps[i - 1].done ? 'bg-ivt-accent-bright' : 'bg-white/20'" aria-hidden="true" />
                        <span class="relative flex h-8 w-8 items-center justify-center rounded-full text-[13px] font-extrabold" :class="step.done ? 'bg-ivt-accent-bright text-ivt-accent-ink' : i === current ? 'bg-white text-primary ring-4 ring-white/25' : 'bg-primary-deep text-white/60 ring-1 ring-white/25'">
                            <IconCheck v-if="step.done" class="h-4 w-4" /><template v-else>{{ i + 1 }}</template>
                        </span>
                        <span class="text-[12px] font-bold" :class="step.done || i === current ? 'text-white' : 'text-white/55'">{{ step.label }}</span>
                    </li>
                </ol>
            </div>
        </section>

        <div class="relative mx-auto -mt-8 max-w-[1600px] px-3 pb-12 sm:px-6 lg:px-8">
            <div v-if="!design" class="rounded-[32px] bg-white px-6 py-14 text-center shadow-ivt-deep">
                <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-brand text-white shadow-glow-primary"><IconEnvelope class="h-10 w-10" /></span>
                <p class="mt-5 font-display text-[24px] font-extrabold">Nu ai ales încă un model</p>
                <p class="mx-auto mt-1.5 max-w-sm text-[14px] text-ivt-ink-soft">Alege unul, scrie textul tău și vezi-l animat. E gratuit până vrei să îl trimiți.</p>
                <Link :href="route('shop.index')" class="btn-brand pressable mt-6 inline-flex items-center gap-2 rounded-full px-7 py-4 text-[15px] font-bold">Vezi modelele <IconArrowRight class="h-5 w-5" /></Link>
            </div>

            <div v-else class="grid gap-4 md:grid-cols-[minmax(0,21rem)_1fr] xl:grid-cols-[minmax(0,26rem)_1fr] md:items-start">
                <!-- The invitation itself -->
                <div class="rounded-[32px] bg-white p-3 shadow-ivt-deep md:sticky md:top-32">
                    <div class="mx-auto max-w-sm">
                        <Card :design="design" :data="invitation" :watermark="!owned" />
                    </div>
                    <a :href="route('shop.preview', design.slug)" target="_blank" class="btn-brand pressable mt-3 flex items-center justify-center gap-2 rounded-full py-4 text-[14px] font-bold"><IconSparkle class="h-5 w-5" /> Vezi invitația animată</a>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <Link :href="route('shop.show', design.slug)" class="pressable flex items-center justify-center gap-1.5 rounded-full bg-ivt-paper-2 py-3 text-[13px] font-bold text-primary"><IconPencilSimple class="h-4 w-4" /> Modifică</Link>
                        <Link :href="route('shop.index')" class="pressable flex items-center justify-center rounded-full bg-ivt-paper-2 py-3 text-[13px] font-bold text-primary">Alt model</Link>
                    </div>
                </div>

                <div class="grid gap-4 xl:grid-cols-2 xl:items-start">
                    <!-- Payment -->
                    <section v-if="!owned && order?.status === 'pending'" :class="box">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-warning-50 text-warning-600"><IconClock class="h-6 w-6" /></span>
                            <div>
                                <p class="font-display text-[20px] font-extrabold">Așteptăm transferul</p>
                                <p class="text-[13px] text-ivt-ink-soft">Activăm invitația după ce vedem banii în cont.</p>
                            </div>
                        </div>
                        <dl class="mt-4 divide-y divide-ivt-line rounded-3xl bg-ivt-paper-2 px-4 text-[13.5px]">
                            <div v-for="row in [['Model', order.design], ['Sumă', `${order.amount.toLocaleString('ro-RO')} ${order.currency}`], ['Beneficiar', bank.name], ['IBAN', bank.iban], ['Banca', bank.bank], ['Referință', order.reference]].filter((item) => item[1])" :key="row[0]" class="flex justify-between gap-3 py-3">
                                <dt class="text-ivt-ink-soft">{{ row[0] }}</dt>
                                <dd class="break-all text-right font-bold" :class="row[0] === 'Referință' && 'text-primary'">{{ row[1] }}</dd>
                            </div>
                        </dl>
                        <button type="button" class="pressable mt-3 w-full py-2 text-[13px] font-bold text-ivt-ink-soft" :disabled="busy" @click="cancel">Anulează comanda</button>
                    </section>

                    <section v-else-if="!owned" class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-ivt-ink-2 to-primary-deep p-6 text-white shadow-ivt-deep">
                        <span class="pointer-events-none absolute -right-10 -top-12 h-44 w-44 rounded-full bg-primary-bright/40 blur-2xl" aria-hidden="true" />
                        <div class="relative">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-ivt-accent-bright">Un pas până la trimitere</p>
                            <div class="mt-2 flex flex-wrap items-end justify-between gap-2">
                                <p class="font-display text-[22px] font-extrabold">Activează invitația</p>
                                <p class="font-display text-[36px] font-extrabold leading-none">{{ priceLabel(design.price) }}</p>
                            </div>
                            <ul class="mt-4 space-y-2 text-[13.5px] text-white/85">
                                <li v-for="item in ['Link propriu și cod QR', 'Invitați nelimitați, confirmări online', 'Fără marcajul „Previzualizare”']" :key="item" class="flex items-center gap-2"><IconCheck class="h-4 w-4 flex-none text-ivt-accent-bright" /> {{ item }}</li>
                            </ul>
                            <p v-if="order?.status === 'rejected'" class="mt-4 rounded-2xl bg-danger-50 px-4 py-3 text-[13px] text-danger-700">Comanda {{ order.reference }} nu a fost confirmată. {{ order.note }}</p>
                            <button type="button" class="pressable mt-5 w-full rounded-full bg-white py-4 text-[15px] font-bold text-primary disabled:opacity-60" :disabled="busy" @click="buy">Plătește prin transfer</button>
                        </div>
                    </section>

                    <p v-if="activeDesign" class="xl:col-span-2 rounded-3xl bg-primary/10 px-4 py-3 text-[13px] font-bold text-primary">Invitații tăi văd în continuare modelul „{{ activeDesign }}”.</p>

                    <!-- Sharing -->
                    <section v-if="link" :class="box">
                        <p class="font-display text-[20px] font-extrabold">Trimite invitația</p>
                        <p class="text-[13px] text-ivt-ink-soft">Un singur link pentru toți. Cine confirmă apare în lista de invitați.</p>
                        <div class="mt-4 flex flex-col items-center gap-4 sm:flex-row">
                            <img :src="qr" alt="Cod QR cu linkul invitației" class="h-36 w-36 flex-none rounded-3xl border border-ivt-line p-2" />
                            <div class="w-full min-w-0 space-y-2">
                                <p class="break-all rounded-2xl bg-ivt-paper-2 px-4 py-3 text-[12.5px] font-medium">{{ link }}</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" class="pressable flex items-center justify-center gap-1.5 rounded-full bg-primary/10 py-3 text-[13px] font-bold text-primary" @click="copy"><IconCheck v-if="copied" class="h-4 w-4" /> {{ copied ? 'Copiat' : 'Copiază' }}</button>
                                    <button type="button" class="btn-brand pressable flex items-center justify-center gap-1.5 rounded-full py-3 text-[13px] font-bold" @click="share"><IconShare class="h-4 w-4" /> Trimite</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- What the guests read -->
                    <section :class="box">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-display text-[20px] font-extrabold">Detalii</p>
                            <Link :href="route('shop.show', design.slug)" class="text-[13px] font-bold text-primary">Editează</Link>
                        </div>
                        <ul class="mt-3 space-y-2">
                            <li v-for="item in details" :key="item.key" class="flex items-center gap-3 rounded-2xl bg-ivt-paper-2 p-3">
                                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-white text-primary"><component :is="item.icon" class="h-5 w-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[12px] font-bold text-ivt-ink-faint">{{ item.label }}</span>
                                    <span class="block break-words text-[14px] font-bold first-letter:uppercase" :class="!item.value && 'text-ivt-ink-faint'">{{ item.value ?? 'Necompletat' }}</span>
                                </span>
                            </li>
                        </ul>
                    </section>

                    <Link :href="route('planning.guests')" class="pressable group flex items-center gap-3 rounded-[28px] bg-white p-5 shadow-ivt-soft">
                        <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-brand text-white"><IconUsersGroup class="h-6 w-6" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-[17px] font-bold">Lista de invitați</span>
                            <span class="block text-[12.5px] text-ivt-ink-soft">Răspunsuri și linkuri personale</span>
                        </span>
                        <IconArrowRight class="h-5 w-5 flex-none text-primary transition group-hover:translate-x-1" />
                    </Link>

                    <a v-if="hasInvoice" :href="route('my-invitation.invoice')" target="_blank" rel="noopener" class="block text-center text-[13px] font-bold text-primary xl:col-span-2">Vezi factura</a>
                </div>
            </div>
        </div>

        <ShareSheet v-if="sharing" v-bind="sharing" @close="sharing = null" />
    </ClientLayout>
</template>
