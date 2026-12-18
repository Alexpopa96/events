<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import { lei } from '@/Composables/useMoney';
import { IconUsersGroup, IconClipboardList, IconFileText, IconEnvelope, IconCheck, IconArrowRight, IconSparkle, IconLock, IconShieldCheck, IconBolt } from '@/icons';

const props = defineProps({
    hasEvent: { type: Boolean, required: true },
    active: { type: Boolean, default: false },
    price: { type: Number, default: 0 },
    order: { type: Object, default: null },
    bank: { type: Object, default: () => ({}) },
    hasInvoice: { type: Boolean, default: false },
});

const features = [
    { title: 'Așezare la mese', text: 'Faci mesele și așezi invitații, fără să depășești locurile.', route: 'planning.tables', icon: IconUsersGroup },
    { title: 'Meniuri', text: 'Invitații aleg meniul la confirmare, iar tu vezi totalurile.', route: 'planning.menu', icon: IconClipboardList },
    { title: 'Album foto cu cod QR', text: 'Invitații trimit pozele de la petrecere în albumul tău.', route: 'planning.album', icon: IconEnvelope },
];

const perks = ['Plată unică, fără abonament', 'Valabil pentru tot evenimentul', 'Activare după confirmarea plății'];

const pending = computed(() => !props.active && props.order?.status === 'pending');
const buy = () => router.post(route('planning.plus.buy'), {}, { preserveScroll: true });
const cancel = () => router.delete(route('planning.plus.cancel'), { preserveScroll: true });
</script>

<template>
    <Shell title="Eveniment Plus" active="plus" :has-event="hasEvent">
        <template #hero>
            <p class="text-[13px] text-white/80">{{ active ? 'Pachetul este activ pentru evenimentul tău.' : 'O singură plată, pentru tot evenimentul.' }}</p>
        </template>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_400px] lg:items-start lg:gap-6">
            <!-- Purchase / status: first on phones, sticky on the side on desktop. -->
            <aside class="order-first space-y-3 lg:order-last lg:sticky lg:top-24">
                <section v-if="active" class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep to-primary p-6 text-white shadow-glow-primary">
                    <span class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                    <span class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 backdrop-blur"><IconShieldCheck class="h-6 w-6" /></span>
                    <p class="relative mt-4 font-display text-[22px] font-extrabold !text-white">Eveniment Plus este activ</p>
                    <p class="relative mt-1 text-[13px] text-white/80">Toate uneltele de mai jos sunt deschise pentru evenimentul tău.</p>
                    <a v-if="hasInvoice" :href="route('planning.plus.invoice')" target="_blank" rel="noopener" class="pressable relative mt-4 inline-flex rounded-full bg-white/15 px-4 py-2 text-[13px] font-bold text-white backdrop-blur">Vezi factura</a>
                </section>

                <section v-else-if="pending" class="rounded-[28px] bg-white p-5 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-2 ring-primary">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-primary"><IconBolt class="h-3.5 w-3.5" /> În așteptare</span>
                    <p class="mt-3 font-display text-[20px] font-bold">Așteptăm transferul</p>
                    <p class="mt-1 text-[13px] text-ivt-ink-soft">Pachetul pornește după ce confirmăm plata.</p>
                    <dl class="mt-4 divide-y divide-ivt-line rounded-2xl bg-ivt-paper-2 px-4 text-[13.5px]">
                        <div v-for="row in [['Sumă', lei(order.amount)], ['Referință', order.reference], ['Beneficiar', bank.name], ['Bancă', bank.bank], ['IBAN', bank.iban]].filter((item) => item[1])" :key="row[0]" class="flex justify-between gap-3 py-2.5">
                            <dt class="text-ivt-ink-faint">{{ row[0] }}</dt>
                            <dd class="select-all break-all text-right font-bold">{{ row[1] }}</dd>
                        </div>
                    </dl>
                    <button type="button" class="mt-3 w-full py-2 text-[13px] font-bold text-danger-700" @click="cancel">Renunț la comandă</button>
                </section>

                <section v-else class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep to-primary p-6 text-white shadow-glow-primary">
                    <span class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
                    <p v-if="order?.status === 'rejected'" class="relative mb-4 rounded-2xl bg-white/15 px-3 py-2 text-[13px] text-white">Plata anterioară nu a fost confirmată. {{ order.note }}</p>
                    <span class="relative inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wide backdrop-blur"><IconSparkle class="h-3.5 w-3.5" /> Eveniment Plus</span>
                    <p class="relative mt-4 font-display text-[44px] font-extrabold leading-none !text-white">{{ lei(price) }}</p>
                    <p class="relative mt-1 text-[12.5px] text-white/75">plată unică, TVA inclus</p>
                    <ul class="relative mt-5 space-y-2">
                        <li v-for="perk in perks" :key="perk" class="flex items-center gap-2 text-[13.5px]">
                            <span class="flex h-5 w-5 flex-none items-center justify-center rounded-full bg-white/20"><IconCheck class="h-3 w-3" /></span>{{ perk }}
                        </li>
                    </ul>
                    <button type="button" class="pressable relative mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-white py-3.5 text-sm font-bold text-primary shadow-ivt-deep" @click="buy">
                        Cumpără Eveniment Plus <IconArrowRight class="h-4 w-4" />
                    </button>
                </section>

                <a v-if="hasInvoice && !active" :href="route('planning.plus.invoice')" target="_blank" rel="noopener" class="block text-center text-[13px] font-bold text-primary">Vezi factura</a>
            </aside>

            <ul class="grid gap-3 sm:grid-cols-2">
                <li v-for="feature in features" :key="feature.route" class="min-w-0">
                    <component :is="active ? Link : 'div'" :href="active ? route(feature.route) : undefined" class="group relative flex h-full flex-col gap-4 overflow-hidden rounded-[28px] border border-primary/15 bg-gradient-to-br from-white via-white to-primary/10 p-6 shadow-ivt-deep ring-1 ring-primary/10 transition-all duration-300 hover:-translate-y-1 hover:border-primary/40 hover:shadow-glow-primary" :class="active ? 'pressable' : ''">
                        <span class="flex h-16 w-16 flex-none items-center justify-center rounded-[20px] bg-gradient-to-br from-primary to-primary-deep text-white shadow-glow-primary ring-4 ring-primary/10"><component :is="feature.icon" class="h-7 w-7" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-[18px] font-extrabold">{{ feature.title }}</span>
                            <span class="mt-1 block text-[13px] leading-relaxed text-ivt-ink-soft">{{ feature.text }}</span>
                        </span>
                        <IconArrowRight v-if="active" class="absolute right-5 top-5 h-5 w-5 text-primary transition-transform group-hover:translate-x-0.5" />
                        <IconLock v-else class="absolute right-5 top-5 h-5 w-5 text-primary/50" />
                    </component>
                </li>

                <li v-if="$page.props.assistantEnabled" class="min-w-0">
                    <div class="relative flex h-full flex-col gap-4 overflow-hidden rounded-[28px] border border-primary/15 bg-gradient-to-br from-white via-white to-primary/10 p-6 shadow-ivt-deep ring-1 ring-primary/10 transition-all duration-300 hover:-translate-y-1 hover:border-primary/40 hover:shadow-glow-primary">
                        <span class="flex h-16 w-16 flex-none items-center justify-center rounded-[20px] bg-gradient-to-br from-primary to-primary-deep text-white shadow-glow-primary ring-4 ring-primary/10"><IconSparkle class="h-7 w-7" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-[18px] font-extrabold">Asistent AI de organizare</span>
                            <span class="mt-1 block text-[13px] leading-relaxed text-ivt-ink-soft">{{ active ? 'Îl deschizi din butonul „Asistent” din meniul de sus.' : 'Îți spune ce ai de făcut și cum stai cu bugetul și invitații.' }}</span>
                        </span>
                        <IconLock v-if="!active" class="absolute right-5 top-5 h-5 w-5 text-primary/50" />
                    </div>
                </li>

                <li class="min-w-0">
                    <div class="relative flex h-full flex-col gap-4 overflow-hidden rounded-[28px] border border-primary/15 bg-gradient-to-br from-white via-white to-primary/10 p-6 shadow-ivt-deep ring-1 ring-primary/10 transition-all duration-300 hover:-translate-y-1 hover:border-primary/40 hover:shadow-glow-primary">
                        <span class="flex h-16 w-16 flex-none items-center justify-center rounded-[20px] bg-gradient-to-br from-primary to-primary-deep text-white shadow-glow-primary ring-4 ring-primary/10"><IconFileText class="h-7 w-7" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-[18px] font-extrabold">Export PDF și Excel</span>
                            <span class="mt-1 block text-[13px] leading-relaxed text-ivt-ink-soft">Lista de invitați, mesele și meniurile, pentru restaurant.</span>
                        </span>
                        <div v-if="active" class="grid grid-cols-2 gap-2">
                            <a :href="route('planning.export.pdf')" class="pressable rounded-full bg-primary/10 py-2.5 text-center text-[13px] font-bold text-primary">PDF</a>
                            <a :href="route('planning.export.excel')" class="pressable rounded-full bg-primary/10 py-2.5 text-center text-[13px] font-bold text-primary">Excel</a>
                        </div>
                        <IconLock v-else class="absolute right-5 top-5 h-5 w-5 text-primary/50" />
                    </div>
                </li>
            </ul>
        </div>
    </Shell>
</template>
