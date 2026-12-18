<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import { IconPlus, IconX, IconMagnifyingGlass } from '@/icons';

const props = defineProps({
    options: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
    guests: { type: Array, default: () => [] },
});

const page = usePage();

// One colour per special menu, the same on the totals and on the guests who picked it.
const palette = [
    { bar: 'bg-primary', chip: 'bg-primary/10 text-primary' },
    { bar: 'bg-success-500', chip: 'bg-success-50 text-success-700' },
    { bar: 'bg-warning-500', chip: 'bg-warning-50 text-warning-700' },
    { bar: 'bg-danger-500', chip: 'bg-danger-50 text-danger-700' },
    { bar: 'bg-ivt-blue', chip: 'bg-ivt-blue/10 text-ivt-blue' },
    { bar: 'bg-ivt-teal', chip: 'bg-ivt-teal/10 text-ivt-teal' },
    { bar: 'bg-primary-bright', chip: 'bg-ivt-paper-3 text-ivt-ink' },
    { bar: 'bg-ivt-ink', chip: 'bg-ivt-paper-2 text-ivt-ink-soft' },
];
const tone = (option) => palette[Math.max(0, props.options.indexOf(option)) % palette.length];

const name = ref('');
const custom = ref(false);
const suggestions = computed(() => ['Vegetarian', 'Vegan', 'Meniu copil', 'Fără gluten']
    .filter((item) => !props.options.some((option) => option.toLowerCase() === item.toLowerCase())));
const saveOptions = (options) => router.put(route('planning.menu.options'), { options }, {
    preserveScroll: true,
    onSuccess: () => { name.value = ''; },
});
const add = (value) => value.trim() && props.options.length < 8 && saveOptions([...props.options, value.trim()]);
const drop = async (option) => {
    if (await confirmAction({ title: `Ștergi meniul „${option}”?`, message: 'Cine l-a ales primește meniul Normal.' })) saveOptions(props.options.filter((item) => item !== option));
};

const search = ref('');
// Whoever did not ask for something else gets the default menu.
const special = (menu) => Object.values(menu).reduce((total, count) => total + Number(count || 0), 0);
// "stefan" finds "Ștefan": diacritics are often left out when typing.
const plain = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const filtered = computed(() => props.guests.filter((guest) => plain(guest.name).includes(plain(search.value.trim()))));
const initials = (value) => value.split(/\s+/).filter((part) => /^[\p{L}\p{N}]/u.test(part)).slice(0, 2).map((part) => part[0]).join('').toUpperCase();

const editing = ref(null);
const form = useForm({ menu: {} });
const open = (guest) => {
    form.clearErrors();
    form.menu = { ...guest.menu };
    editing.value = guest;
};
const left = computed(() => (editing.value ? editing.value.seats - special(form.menu) : 0));
const step = (option, by) => {
    if (by > 0 && left.value <= 0) return;
    form.menu[option] = Math.max(0, Number(form.menu[option] || 0) + by);
};
const save = () => form.put(route('planning.menu.guest', editing.value.id), { preserveScroll: true, onSuccess: () => { editing.value = null; } });
</script>

<template>
    <Shell title="Meniuri" active="plus" sub="menu">
        <template #hero>
            <p class="text-[13px] text-white/80">Toți primesc meniul Normal. Marchezi doar excepțiile.</p>
        </template>

        <section class="rounded-[28px] border-2 border-primary/30 bg-white p-3 shadow-ivt-deep">
            <ul class="space-y-2">
                <li v-for="(menu, index) in totals" :key="menu.name" class="flex items-center gap-3 rounded-2xl py-2.5 pl-4 pr-2.5" :class="index ? tone(menu.name).chip : 'bg-primary text-white'">
                    <span class="min-w-0 flex-1 truncate text-[16px] font-extrabold">{{ menu.name }}</span>
                    <span class="font-display text-[30px] font-extrabold leading-none tabular-nums">{{ menu.count }}</span>
                    <button v-if="index" type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white shadow-ivt-soft" :aria-label="`Șterge ${menu.name}`" @click="drop(menu.name)"><IconX class="h-3.5 w-3.5" /></button>
                    <span v-else class="w-9 flex-none" />
                </li>
            </ul>

            <div v-if="options.length < 8" class="mt-3 flex flex-wrap gap-2">
                <button v-for="item in suggestions" :key="item" type="button" class="pressable flex items-center gap-1 rounded-full bg-primary/10 px-3.5 py-2 text-[13px] font-bold text-primary" @click="add(item)">
                    <IconPlus class="h-3.5 w-3.5" /> {{ item }}
                </button>
                <button v-if="!custom" type="button" class="pressable rounded-full px-3.5 py-2 text-[13px] font-bold text-ivt-ink-soft ring-1 ring-ivt-line" @click="custom = true">Alt meniu</button>
            </div>
            <form v-if="custom && options.length < 8" class="mt-3 flex gap-2" @submit.prevent="add(name)">
                <input v-model="name" type="text" maxlength="40" placeholder="Numele meniului" class="h-12 min-w-0 flex-1 rounded-full border-2 border-primary/40 px-4 text-[14px] font-semibold focus:border-primary focus:ring-4 focus:ring-primary/15" />
                <button type="submit" class="btn-brand pressable flex h-12 w-12 flex-none items-center justify-center rounded-full" aria-label="Adaugă"><IconPlus class="h-5 w-5" /></button>
            </form>
            <p v-for="error in Object.values(page.props.errors)" :key="error" class="mt-2 text-[13px] text-danger-700">{{ error }}</p>
        </section>

        <template v-if="options.length && guests.length">
            <label class="relative block">
                <span class="sr-only">Caută un invitat</span>
                <span class="pointer-events-none absolute left-1.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-primary text-white"><IconMagnifyingGlass class="h-4 w-4" /></span>
                <input v-model="search" type="search" placeholder="Cine are alt meniu? Caută…" class="h-12 w-full rounded-full border-2 border-primary/40 bg-white pl-[3.25rem] pr-3 text-[14px] font-semibold shadow-ivt-deep focus:border-primary focus:ring-4 focus:ring-primary/15" />
            </label>

            <ul class="space-y-2">
                <li v-for="guest in filtered" :key="guest.id">
                    <button type="button" class="pressable flex w-full items-center gap-3 rounded-3xl border-2 border-l-[6px] bg-white p-3 text-left shadow-ivt-deep" :class="special(guest.menu) ? 'border-primary/50 border-l-primary' : 'border-primary/20 border-l-primary/40'" @click="open(guest)">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-primary/10 text-[13px] font-bold text-primary">{{ initials(guest.name) }}</span>
                        <span class="min-w-0 flex-1 truncate text-[15px] font-bold">{{ guest.name }}</span>
                        <span class="flex max-w-[55%] flex-wrap justify-end gap-1">
                            <span v-for="(count, option) in guest.menu" :key="option" class="rounded-full px-2.5 py-1 text-[11.5px] font-bold" :class="tone(option).chip">{{ count }} × {{ option }}</span>
                            <span v-if="!special(guest.menu)" class="text-[12.5px] font-bold text-ivt-ink-faint">Normal</span>
                        </span>
                    </button>
                </li>
            </ul>
            <p v-if="!filtered.length" class="py-4 text-center text-[14px] text-ivt-ink-soft">Niciun invitat cu numele acesta.</p>
        </template>

        <Sheet v-if="editing" :title="editing.name" @close="editing = null">
            <form class="space-y-2" @submit.prevent="save">
                <p class="text-[13px] font-bold text-ivt-ink-faint">{{ Math.max(0, left) }} × Normal</p>
                <div v-for="option in options" :key="option" class="flex items-center justify-between gap-3 rounded-3xl bg-ivt-paper-2 py-2.5 pl-4 pr-2.5">
                    <span class="min-w-0 truncate text-[14.5px] font-bold">{{ option }}</span>
                    <span class="flex flex-none items-center gap-2.5">
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="!form.menu[option]" :aria-label="`Mai puțin ${option}`" @click="step(option, -1)">−</button>
                        <span class="w-6 text-center font-display text-[20px] font-extrabold tabular-nums">{{ form.menu[option] || 0 }}</span>
                        <button type="button" class="pressable h-10 w-10 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="left <= 0" :aria-label="`Încă un ${option}`" @click="step(option, 1)">+</button>
                    </span>
                </div>
                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Salvează</button>
            </form>
        </Sheet>
    </Shell>
</template>
