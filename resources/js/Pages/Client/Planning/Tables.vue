<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import { IconPlus, IconX, IconPencilSimple, IconArrowRight, IconUsersGroup, IconCheck, IconMagnifyingGlass } from '@/icons';

const props = defineProps({
    tables: { type: Array, default: () => [] },
    guests: { type: Array, default: () => [] },
});

const page = usePage();
const sum = (guests) => guests.reduce((total, guest) => total + guest.seats, 0);
const unseated = computed(() => props.guests.filter((guest) => !guest.table_id));
const at = (table) => props.guests.filter((guest) => guest.table_id === table.id);
const taken = (table) => sum(at(table));
const free = (table) => table.seats - taken(table);

const people = computed(() => sum(props.guests));
const waiting = computed(() => sum(unseated.value));
const percent = computed(() => (people.value ? Math.round(((people.value - waiting.value) / people.value) * 100) : 0));

// The chairs around a table: confirmed people first, then the ones still to answer, then the free seats.
const chairs = (table) => {
    const seated = at(table);
    const confirmed = sum(seated.filter((guest) => guest.confirmed));
    const total = sum(seated);
    const count = Math.max(table.seats, total);
    const radius = Math.min(6.5, 110 / count);

    return Array.from({ length: count }, (_, index) => {
        const angle = (index / count) * 2 * Math.PI - Math.PI / 2;

        return {
            x: 50 + 42 * Math.cos(angle),
            y: 50 + 42 * Math.sin(angle),
            r: radius,
            tone: index < confirmed ? 'fill-primary' : index < total ? 'fill-primary/40' : 'fill-ivt-line',
        };
    });
};

const initials = (name) => name.split(/\s+/).filter((part) => /^[\p{L}\p{N}]/u.test(part)).slice(0, 2).map((part) => part[0]).join('').toUpperCase();

const seat = (guest, tableId, done) => router.patch(route('planning.tables.seat', guest.id), { table_id: tableId }, { preserveScroll: true, onSuccess: done });

// Two ways in: a table looking for guests, or a guest looking for a table.
const filling = ref(null);
const placing = ref(null);
const search = ref('');
const close = () => { filling.value = null; placing.value = null; search.value = ''; };

// "stefan" finds "Ștefan": diacritics are often left out when typing.
const plain = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const matches = computed(() => unseated.value.filter((guest) => plain(guest.name).includes(plain(search.value.trim()))));

// null = closed, 0 = new tables, otherwise the id being edited.
const editing = ref(null);
const form = useForm({ name: 'Masa', seats: 10, count: 1 });
const open = (table = null) => {
    form.clearErrors();
    Object.assign(form, { name: table?.name ?? 'Masa', seats: table?.seats ?? 10, count: table ? 1 : 5 });
    editing.value = table?.id ?? 0;
};
const step = (field, by) => { form[field] = Math.min(50, Math.max(1, Number(form[field] || 1) + by)); };
const options = { preserveScroll: true, onSuccess: () => { editing.value = null; } };
const save = () => (editing.value
    ? form.put(route('planning.tables.update', editing.value), options)
    : form.post(route('planning.tables.store'), options));
const remove = async () => {
    if (await confirmAction({ title: `Ștergi ${form.name}?`, message: 'Invitații de la ea rămân neașezați.' })) router.delete(route('planning.tables.destroy', editing.value), options);
};
</script>

<template>
    <Shell title="Mese" active="plus" sub="tables">
        <template #aside>
            <div class="flex flex-none items-center gap-3">
                <p class="text-right">
                    <span class="block font-display text-[22px] font-extrabold leading-tight">{{ people - waiting }} din {{ people }}</span>
                    <span class="block text-[12px] text-white/75">persoane așezate</span>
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

        <!-- Still without a place: tap one to choose the table. -->
        <section v-if="unseated.length && tables.length" class="rounded-[28px] bg-white p-4 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-2 ring-primary/25">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-[17px] font-bold">De așezat</h2>
                <span class="rounded-full bg-primary px-2.5 py-1 text-[12px] font-bold text-white">{{ waiting }}</span>
            </div>
            <ul class="scroll-row mt-3 !gap-2 !pb-1">
                <li v-for="guest in unseated" :key="guest.id" class="w-20 flex-none snap-start">
                    <button type="button" class="pressable flex w-full flex-col items-center gap-1.5" @click="placing = guest">
                        <span class="relative flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-[15px] font-bold text-primary">
                            {{ initials(guest.name) }}
                            <span class="absolute -bottom-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-ivt-ink px-1 text-[10.5px] font-bold text-white ring-2 ring-white">{{ guest.seats }}</span>
                        </span>
                        <span class="w-full truncate text-center text-[11.5px] font-bold">{{ guest.name }}</span>
                    </button>
                </li>
            </ul>
        </section>

        <ul v-if="tables.length" class="grid gap-3 sm:grid-cols-2">
            <li v-for="table in tables" :key="table.id" class="rounded-[28px] bg-white p-4 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10">
                <div class="flex items-center gap-4">
                    <div class="relative h-28 w-28 flex-none" role="img" :aria-label="`${taken(table)} din ${table.seats} locuri ocupate`">
                        <svg viewBox="-2 -2 104 104" class="h-full w-full">
                            <circle cx="50" cy="50" r="29" :class="free(table) === 0 ? 'fill-success-50' : 'fill-primary/10'" />
                            <circle v-for="(chair, index) in chairs(table)" :key="index" :cx="chair.x" :cy="chair.y" :r="chair.r" :class="chair.tone" />
                        </svg>
                        <span class="absolute inset-0 flex flex-col items-center justify-center leading-none">
                            <span class="font-display text-[20px] font-extrabold tabular-nums" :class="free(table) < 0 ? 'text-danger-700' : 'text-ivt-ink'">{{ taken(table) }}</span>
                            <span class="text-[10px] font-bold text-ivt-ink-faint">din {{ table.seats }}</span>
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1">
                            <h3 class="min-w-0 flex-1 truncate font-display text-[19px] font-extrabold">{{ table.name }}</h3>
                            <button type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft" :aria-label="`Modifică ${table.name}`" @click="open(table)"><IconPencilSimple class="h-4 w-4" /></button>
                        </div>
                        <p class="text-[12.5px] font-bold" :class="free(table) > 0 ? 'text-ivt-ink-faint' : free(table) < 0 ? 'text-danger-700' : 'text-success-700'">
                            {{ free(table) > 0 ? `${free(table)} ${free(table) === 1 ? 'loc liber' : 'locuri libere'}` : free(table) < 0 ? `${-free(table)} peste capacitate` : 'Completă' }}
                        </p>
                        <button v-if="free(table) > 0" type="button" class="pressable mt-2.5 flex items-center gap-1.5 rounded-full bg-primary px-4 py-2 text-[12.5px] font-bold text-white shadow-glow-primary" @click="filling = table">
                            <IconPlus class="h-3.5 w-3.5" /> Așază
                        </button>
                    </div>
                </div>

                <ul v-if="at(table).length" class="mt-3 flex flex-wrap gap-1.5">
                    <li v-for="guest in at(table)" :key="guest.id" class="flex max-w-full items-center gap-1.5 rounded-full py-1 pl-3 pr-1 text-[12.5px] font-bold" :class="guest.confirmed ? 'bg-primary/10 text-primary' : 'border border-dashed border-primary/40 text-ivt-ink-soft'">
                        <span class="min-w-0 truncate">{{ guest.name }}</span>
                        <span class="flex-none opacity-60">{{ guest.seats }}</span>
                        <button type="button" class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-white/70" :aria-label="`Ridică ${guest.name} de la masă`" @click="seat(guest, null)"><IconX class="h-3 w-3" /></button>
                    </li>
                </ul>
            </li>
        </ul>

        <div v-else class="rounded-[28px] bg-white px-6 py-10 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-primary/10 text-primary"><IconUsersGroup class="h-8 w-8" /></span>
            <p class="mt-4 font-display text-[20px] font-bold">Fă planul meselor</p>
            <p class="mt-1.5 text-[13.5px] text-ivt-ink-soft">Adaugi mesele o singură dată, apoi așezi invitații din două atingeri.</p>
        </div>
        <p v-if="tables.length && guests.some((guest) => !guest.confirmed)" class="px-2 text-center text-[12px] text-ivt-ink-faint">Scaunele deschise la culoare sunt ale celor care nu au confirmat încă.</p>

        <button type="button" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-4 text-sm font-bold" @click="open()">
            <IconPlus class="h-4 w-4" /> Adaugă mese
        </button>

        <Sheet v-if="filling" :title="`Cine stă la ${filling.name}?`" @close="close">
            <p class="mb-3 text-[13px] font-bold text-ivt-ink-faint">{{ free(filling) }} {{ free(filling) === 1 ? 'loc liber' : 'locuri libere' }}</p>
            <p v-if="!unseated.length" class="flex items-center gap-2 text-[14px] font-bold text-success-700"><IconCheck class="h-5 w-5" /> Toți invitații sunt așezați.</p>
            <p v-if="page.props.errors.table_id" class="mb-2 text-[13px] text-danger-700">{{ page.props.errors.table_id }}</p>
            <label v-if="unseated.length" class="sticky -top-5 z-10 -mx-1 mb-2 block bg-white px-1 py-2">
                <span class="sr-only">Caută un invitat</span>
                <span class="pointer-events-none absolute left-2.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-primary text-white"><IconMagnifyingGlass class="h-4 w-4" /></span>
                <input v-model="search" type="search" placeholder="Caută un invitat…" class="h-12 w-full rounded-full border-2 border-primary/40 bg-white pl-[3.25rem] pr-3 text-[14px] font-semibold focus:border-primary focus:ring-4 focus:ring-primary/15" />
            </label>
            <p v-if="unseated.length && !matches.length" class="py-4 text-center text-[14px] text-ivt-ink-soft">Niciun invitat neașezat cu numele acesta.</p>
            <ul class="space-y-2">
                <li v-for="guest in matches" :key="guest.id">
                    <button type="button" class="pressable flex w-full items-center gap-3 rounded-3xl bg-ivt-paper-2 p-3 text-left disabled:opacity-40" :disabled="guest.seats > free(filling)" @click="seat(guest, filling.id, close)">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-white text-[13px] font-bold text-primary">{{ initials(guest.name) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold">{{ guest.name }}</span>
                            <span class="block text-[12px] text-ivt-ink-faint">{{ guest.seats }} {{ guest.seats === 1 ? 'loc' : 'locuri' }}{{ guest.seats > free(filling) ? ' · nu încap' : '' }}</span>
                        </span>
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-primary text-white"><IconPlus class="h-4 w-4" /></span>
                    </button>
                </li>
            </ul>
        </Sheet>

        <Sheet v-if="placing" :title="`Unde stă ${placing.name}?`" @close="close">
            <p v-if="page.props.errors.table_id" class="mb-2 text-[13px] text-danger-700">{{ page.props.errors.table_id }}</p>
            <ul class="space-y-2">
                <li v-for="table in tables" :key="table.id">
                    <button type="button" class="pressable flex w-full items-center justify-between gap-3 rounded-3xl bg-ivt-paper-2 px-4 py-3.5 text-left disabled:opacity-40" :disabled="placing.seats > free(table)" @click="seat(placing, table.id, close)">
                        <span class="min-w-0">
                            <span class="block truncate text-[15px] font-bold">{{ table.name }}</span>
                            <span class="block text-[12px] text-ivt-ink-faint">{{ Math.max(0, free(table)) }} {{ free(table) === 1 ? 'loc liber' : 'locuri libere' }} din {{ table.seats }}</span>
                        </span>
                        <IconArrowRight class="h-4 w-4 flex-none text-primary" />
                    </button>
                </li>
            </ul>
        </Sheet>

        <Sheet v-if="editing !== null" :title="editing ? 'Modifică masa' : 'Mese noi'" @close="editing = null">
            <form class="space-y-3" @submit.prevent="save">
                <label class="block text-[12px] font-bold text-ivt-ink-faint">Nume
                    <input v-model="form.name" type="text" maxlength="50" class="mt-1 w-full rounded-2xl border-ivt-line py-3 text-ivt-ink focus:border-primary focus:ring-primary" required />
                </label>
                <div v-for="[field, label] in editing ? [['seats', 'Locuri la masă']] : [['seats', 'Locuri la masă'], ['count', 'Câte mese']]" :key="field" class="flex items-center justify-between gap-3 rounded-2xl bg-ivt-paper-2 px-4 py-2.5">
                    <span class="text-[14px] font-bold">{{ label }}</span>
                    <span class="flex items-center gap-3">
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form[field] <= 1" :aria-label="`${label}: mai puțin`" @click="step(field, -1)">−</button>
                        <span class="w-7 text-center font-display text-[20px] font-extrabold tabular-nums" aria-live="polite">{{ form[field] }}</span>
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form[field] >= 50" :aria-label="`${label}: mai mult`" @click="step(field, 1)">+</button>
                    </span>
                </div>
                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Salvează</button>
                <button v-if="editing" type="button" class="w-full py-2 text-sm font-bold text-danger-700" @click="remove">Șterge masa</button>
            </form>
        </Sheet>
    </Shell>
</template>
