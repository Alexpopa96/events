<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import ShareSheet from '@/Components/Planning/ShareSheet.vue';
import { nativeShare } from '@/Composables/useShareLink';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import TimePickerModal from '@/Components/TimePickerModal.vue';
import { IconPlus, IconShare, IconCalendarDays, IconMapPin, IconPencilSimple, IconMagnifyingGlass, IconChats, IconUsersGroup, IconX, IconEnvelope, IconArrowRight } from '@/icons';

const props = defineProps({
    hasEvent: { type: Boolean, required: true },
    invitation: { type: Object, default: null },
    design: { type: Object, default: null },
    editorUrl: { type: String, default: null },
    guests: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ invited: 0, confirmed: 0, pending: 0, declined: 0 }) },
});

const today = new Date();
today.setHours(0, 0, 0, 0);
const dateButton = 'rounded-2xl border border-ivt-line bg-white py-2.5 pr-3 text-[14px] font-medium text-ivt-ink';

const statuses = {
    pending: { label: 'Fără răspuns', tone: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    yes: { label: 'Vine', tone: 'bg-ivt-teal/10 text-ivt-teal' },
    no: { label: 'Nu vine', tone: 'bg-danger-50 text-danger-700' },
};

// Share of the invited places already confirmed, for the ring in the header.
const percent = computed(() => (props.stats.invited ? Math.round((props.stats.confirmed / props.stats.invited) * 100) : 0));
const counters = computed(() => [
    { key: 'all', label: 'Toți', value: props.stats.invited, tone: 'bg-primary/10 text-primary ring-primary/25', active: 'bg-primary text-white ring-primary shadow-glow-primary' },
    { key: 'yes', label: 'Vin', value: props.stats.confirmed, tone: 'bg-success-50 text-success-700 ring-success-200', active: 'bg-success-600 text-white ring-success-600 shadow-ivt-deep' },
    { key: 'pending', label: 'Așteptăm', value: props.stats.pending, tone: 'bg-warning-50 text-warning-700 ring-warning-200', active: 'bg-warning-500 text-white ring-warning-500 shadow-ivt-deep' },
    { key: 'no', label: 'Nu vin', value: props.stats.declined, tone: 'bg-danger-50 text-danger-700 ring-danger-200', active: 'bg-danger-600 text-white ring-danger-600 shadow-ivt-deep' },
]);

const initials = (name) => name.split(/\s+/).filter((part) => /^[\p{L}\p{N}]/u.test(part)).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
const dots = { pending: 'bg-ivt-ink-faint', yes: 'bg-ivt-teal', no: 'bg-danger-500' };
const step = (by) => { form.party_size = Math.min(20, Math.max(1, Number(form.party_size || 1) + by)); };

const filter = ref('all');
const search = ref('');
const filtered = computed(() => props.guests.filter((guest) => (filter.value === 'all' || guest.status === filter.value)
    && guest.name.toLowerCase().includes(search.value.trim().toLowerCase())));

// null = closed, 0 = a new guest, otherwise the id being edited.
const editing = ref(null);
const form = useForm({ name: '', phone: '', party_size: 1, status: 'pending', attending: null });
const open = (guest = null) => {
    form.clearErrors();
    Object.assign(form, {
        name: guest?.name ?? '', phone: guest?.phone ?? '', party_size: guest?.party_size ?? 1,
        status: guest?.status ?? 'pending', attending: guest?.attending ?? null,
    });
    editing.value = guest?.id ?? 0;
};
const options = { preserveScroll: true, onSuccess: () => { editing.value = null; } };
const save = () => {
    // Fewer places than before also means fewer can come.
    if (form.attending) form.attending = Math.min(form.attending, Number(form.party_size));

    return editing.value
        ? form.put(route('planning.guests.update', editing.value), options)
        : form.post(route('planning.guests.store'), options);
};
const remove = async () => {
    if (await confirmAction({ title: `Ștergi invitatul ${form.name}?`, message: 'Linkul lui nu va mai funcționa.' })) router.delete(route('planning.guests.destroy', editing.value), options);
};

const writing = ref(false);
const invite = useForm({ title: '', message: '', date: '', time: '', venue: '', address: '', respond_by: '' });
const openInvitation = () => {
    if (props.editorUrl) return router.visit(props.editorUrl);
    Object.keys(invite.data()).forEach((key) => { invite[key] = props.invitation[key] ?? ''; });
    writing.value = true;
};
const saveInvitation = () => invite.put(route('planning.invitation'), { preserveScroll: true, onSuccess: () => { writing.value = false; } });

// Set when the page has to offer the apps itself.
const sharing = ref(null);
const share = async (guest) => {
    const data = { title: props.invitation.title, text: `${guest.name}, ai o invitație: ${props.invitation.title}`, url: guest.link };
    if (!await nativeShare(data)) sharing.value = { ...data, phone: guest.phone || '' };
};
// wa.me wants the number without the plus; Romanian national numbers get the country code.
const whatsapp = (guest) => {
    const digits = (guest.phone || '').replace(/\D/g, '').replace(/^00/, '').replace(/^0/, '40');
    return `https://wa.me/${digits}?text=${encodeURIComponent(`${guest.name}, ai o invitație: ${props.invitation.title}\n${guest.link}`)}`;
};
</script>

<template>
    <Shell title="Invitați" active="guests" :has-event="hasEvent">
        <template #aside>
            <div v-if="hasEvent" class="flex flex-none items-center gap-3">
                <p class="text-right">
                    <span class="block font-display text-[22px] font-extrabold leading-tight">{{ stats.confirmed }} din {{ stats.invited }}</span>
                    <span class="block text-[12px] text-white/75">au confirmat</span>
                </p>
                <div class="relative h-20 w-20 flex-none">
                    <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90" aria-hidden="true">
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="currentColor" stroke-width="3.5" class="text-white/20" />
                        <circle v-if="percent" cx="18" cy="18" r="15.9155" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" :stroke-dasharray="`${percent} 100`" class="text-ivt-accent-bright transition-all duration-700" />
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center font-display text-[17px] font-extrabold">{{ percent }}%</span>
                </div>
            </div>
        </template>

        <!-- The invitation, shown the way it reads for a guest. -->
        <button v-if="invitation" type="button" class="pressable relative block w-full overflow-hidden rounded-[28px] bg-gradient-to-br from-ivt-ink-2 to-ivt-ink p-5 text-left text-white ring-1 ring-primary/40" @click="openInvitation">
            <span class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full bg-primary/50 blur-2xl" aria-hidden="true" />
            <span class="relative flex items-center justify-between gap-3">
                <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-ivt-accent-bright">Invitația ta</span>
                <span class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-[12px] font-bold ring-1 ring-white/20">
                    <IconPencilSimple class="h-3.5 w-3.5" /> {{ invitation.saved ? 'Modifică' : 'Completează' }}
                </span>
            </span>
            <span class="relative mt-3 block text-balance font-display text-[24px] font-extrabold leading-tight">{{ invitation.title }}</span>
            <span class="relative mt-3 flex flex-col gap-1.5 text-[13px] text-white/75">
                <span class="flex items-center gap-2">
                    <IconCalendarDays class="h-4 w-4 flex-none" />
                    <span>{{ invitation.date_label ? `${invitation.date_label}${invitation.time ? `, ora ${invitation.time}` : ''}` : 'Adaugă data' }}</span>
                </span>
                <span class="flex items-center gap-2"><IconMapPin class="h-4 w-4 flex-none" /> <span class="truncate">{{ invitation.venue || 'Adaugă locul' }}</span></span>
            </span>
        </button>

        <Link v-if="hasEvent" :href="route(design ? 'my-invitation.show' : 'shop.index')" class="pressable flex items-center gap-3 rounded-3xl bg-gradient-to-r from-primary/[0.14] via-primary/[0.07] to-white p-4 ring-1 ring-primary/25">
            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary-bright text-white"><IconEnvelope class="h-5 w-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-[15px] font-bold">{{ design ? `Model: ${design.name}` : 'Alege un model de invitație' }}</span>
                <span class="block text-[12.5px] text-ivt-ink-soft">{{ design ? 'Previzualizare, link comun și cod QR' : 'Teme pentru nuntă, botez și aniversare' }}</span>
            </span>
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-primary text-white"><IconArrowRight class="h-4 w-4" /></span>
        </Link>

        <!-- Counters double as filters. -->
        <div v-if="guests.length" class="grid grid-cols-4 gap-2">
            <button v-for="counter in counters" :key="counter.key" type="button" class="pressable rounded-3xl py-4 ring-2 ring-inset transition-all" :class="filter === counter.key ? counter.active : counter.tone" :aria-pressed="filter === counter.key" @click="filter = counter.key">
                <span class="block font-display text-[30px] font-extrabold leading-none tabular-nums">{{ counter.value }}</span>
                <span class="mt-2 block text-[13px] font-extrabold">{{ counter.label }}</span>
            </button>
        </div>

        <div v-if="guests.length" class="flex gap-2">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">Caută un invitat</span>
                <span class="pointer-events-none absolute left-1.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-primary text-white">
                    <IconMagnifyingGlass class="h-4 w-4" />
                </span>
                <input v-model="search" type="search" placeholder="Caută un invitat…" class="h-12 w-full rounded-full border-2 border-primary/40 bg-white pl-[3.25rem] pr-3 text-[14px] font-semibold text-ivt-ink shadow-ivt-deep placeholder:text-ivt-ink-soft focus:border-primary focus:ring-4 focus:ring-primary/15" />
            </label>
            <button type="button" class="btn-brand pressable flex h-12 flex-none items-center gap-1.5 rounded-full px-5 text-sm font-bold" @click="open()">
                <IconPlus class="h-4 w-4" /> Adaugă
            </button>
        </div>

        <ul v-if="filtered.length" class="grid gap-2 lg:grid-cols-2 lg:items-start 2xl:grid-cols-3">
            <li v-for="guest in filtered" :key="guest.id" class="rounded-3xl bg-white p-3 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10">
                <div class="flex items-center gap-2">
                    <button type="button" class="pressable flex min-w-0 flex-1 items-center gap-3 text-left" @click="open(guest)">
                        <span class="relative flex h-12 w-12 flex-none items-center justify-center rounded-full bg-primary/10 text-[14px] font-bold text-primary">
                            {{ initials(guest.name) }}
                            <span class="absolute bottom-0 right-0 h-3.5 w-3.5 rounded-full ring-2 ring-white" :class="dots[guest.status]" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-bold">{{ guest.name }}</span>
                            <span class="block truncate text-[12.5px] text-ivt-ink-faint">
                                {{ statuses[guest.status].label }} · {{ guest.status === 'yes' ? `${guest.attending} din ${guest.party_size}` : guest.party_size }} {{ guest.party_size === 1 ? 'loc' : 'locuri' }}
                            </span>
                        </span>
                    </button>
                    <a :href="whatsapp(guest)" target="_blank" rel="noopener" class="pressable flex h-11 w-11 flex-none items-center justify-center rounded-full bg-ivt-teal/10 text-ivt-teal" :aria-label="`Trimite invitația pe WhatsApp lui ${guest.name}`">
                        <IconChats class="h-5 w-5" />
                    </a>
                    <button type="button" class="pressable flex h-11 w-11 flex-none items-center justify-center rounded-full bg-primary/10 text-primary" :aria-label="`Trimite linkul lui ${guest.name}`" @click="share(guest)">
                        <IconShare class="h-5 w-5" />
                    </button>
                </div>
                <p v-if="guest.note" class="ml-[60px] mt-1.5 rounded-2xl rounded-tl-md bg-ivt-paper-2 px-3 py-2 text-[12.5px] text-ivt-ink-soft">{{ guest.note }}</p>
            </li>
        </ul>
        <p v-else-if="guests.length" class="py-6 text-center text-[14px] text-ivt-ink-soft">Niciun invitat în această listă.</p>

        <div v-else class="rounded-[28px] bg-white px-6 py-10 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-primary/10 text-primary"><IconUsersGroup class="h-8 w-8" /></span>
            <p class="mt-4 font-display text-[20px] font-bold">Începe lista de invitați</p>
            <p class="mt-1.5 text-[13.5px] text-ivt-ink-soft">Fiecare primește un link personal și confirmă în câteva secunde.</p>
            <button type="button" class="btn-brand pressable mt-5 inline-flex items-center gap-2 rounded-full px-6 py-3.5 text-sm font-bold" @click="open()">
                <IconPlus class="h-4 w-4" /> Adaugă primul invitat
            </button>
        </div>

        <Sheet v-if="editing !== null" :title="editing ? 'Modifică invitatul' : 'Invitat nou'" @close="editing = null">
            <form class="space-y-3" @submit.prevent="save">
                <input v-model="form.name" type="text" maxlength="120" placeholder="Nume (ex. Familia Ionescu)" class="w-full rounded-2xl border-ivt-line py-3 focus:border-primary focus:ring-primary" required />
                <input v-model="form.phone" type="tel" maxlength="30" placeholder="Telefon (pentru WhatsApp)" class="w-full rounded-2xl border-ivt-line py-3 focus:border-primary focus:ring-primary" />
                <div class="flex items-center justify-between gap-3 rounded-2xl bg-ivt-paper-2 px-4 py-2.5">
                    <span class="text-[14px] font-bold">Locuri în invitație</span>
                    <span class="flex items-center gap-3">
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.party_size <= 1" aria-label="Un loc mai puțin" @click="step(-1)">−</button>
                        <span class="w-6 text-center font-display text-[20px] font-extrabold tabular-nums" aria-live="polite">{{ form.party_size }}</span>
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.party_size >= 20" aria-label="Un loc în plus" @click="step(1)">+</button>
                    </span>
                </div>
                <template v-if="editing">
                    <div class="grid grid-cols-3 gap-1 rounded-full bg-ivt-paper-2 p-1" role="radiogroup" aria-label="Răspuns">
                        <button v-for="(status, key) in statuses" :key="key" type="button" role="radio" :aria-checked="form.status === key" class="pressable rounded-full py-2 text-[12.5px] font-bold" :class="form.status === key ? 'bg-primary text-white' : 'text-ivt-ink-soft'" @click="form.status = key">{{ status.label }}</button>
                    </div>
                    <div v-if="form.status === 'yes' && form.party_size > 1">
                        <p class="mb-1.5 text-[12px] font-bold text-ivt-ink-faint">Câți vin</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button v-for="n in Number(form.party_size)" :key="n" type="button" class="pressable h-10 w-10 rounded-full text-[14px] font-bold" :class="(form.attending ?? Number(form.party_size)) === n ? 'bg-primary text-white' : 'bg-ivt-paper-2'" @click="form.attending = n">{{ n }}</button>
                        </div>
                    </div>
                </template>
                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Salvează</button>
                <button v-if="editing" type="button" class="flex w-full items-center justify-center gap-1.5 py-2 text-sm font-bold text-danger-700" @click="remove"><IconX class="h-4 w-4" /> Șterge invitatul</button>
            </form>
        </Sheet>

        <Sheet v-if="writing" title="Invitația digitală" @close="writing = false">
            <form class="space-y-3" @submit.prevent="saveInvitation">
                <input v-model="invite.title" type="text" maxlength="120" placeholder="Titlu (ex. Nunta Anei și a lui Mihai)" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" required />
                <textarea v-model="invite.message" rows="3" maxlength="1000" placeholder="Mesajul tău" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" />
                <div class="grid grid-cols-[1fr_8rem] gap-2">
                    <DatePickerModal v-model="invite.date" title="Data evenimentului" placeholder="Data" :min-date="today" :button-class="dateButton" />
                    <TimePickerModal v-model="invite.time" title="Ora evenimentului" :button-class="dateButton" />
                </div>
                <input v-model="invite.venue" type="text" maxlength="150" placeholder="Locația" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" />
                <input v-model="invite.address" type="text" maxlength="250" placeholder="Adresa" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" />
                <div>
                    <label for="invite-respond-by" class="mb-1 block text-[12px] font-bold text-ivt-ink-faint">Confirmări până la</label>
                    <DatePickerModal id="invite-respond-by" v-model="invite.respond_by" title="Confirmări până la" :min-date="today" :max-date="invite.date ? new Date(`${invite.date}T00:00`) : null" :button-class="dateButton" />
                </div>
                <p v-for="error in Object.values(invite.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="invite.processing">Salvează invitația</button>
            </form>
        </Sheet>

        <ShareSheet v-if="sharing" v-bind="sharing" @close="sharing = null" />
    </Shell>
</template>
