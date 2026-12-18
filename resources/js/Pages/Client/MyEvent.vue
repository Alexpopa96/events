<script setup>
/* The onboarding questionnaire: one question per screen, every one optional,
   saved after each step so the client can leave and come back at any time. */
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useAppScreen } from '@/Composables/useAppScreen';
import CountyLocalitySelect from '@/Components/CountyLocalitySelect.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import {
    IconBriefcase, IconCalendarDays, IconCaretLeft, IconCheck, IconDotsThree,
    IconGift, IconHeart, IconMusicNote, IconSparkle, IconUsersGroup,
} from '@/icons';

const props = defineProps({
    answers: { type: Object, required: true },
    completed: { type: Boolean, default: false },
    eventTypes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    guestCounts: { type: Array, default: () => [] },
});

const form = useForm({ ...props.answers, category_ids: [...props.answers.category_ids] });

const steps = [
    { key: 'type', fields: ['event_type', 'name'], title: 'Ce organizezi?', hint: 'Îți arătăm furnizorii potriviți pentru acest tip de eveniment.' },
    { key: 'date', fields: ['event_date'], title: 'Când are loc?', hint: 'Ca să vezi primii furnizorii liberi și să știi cât timp mai ai.' },
    { key: 'place', fields: ['county_id', 'locality_id'], title: 'Unde va fi?', hint: 'Furnizorii din zonă apar primii.' },
    { key: 'guests', fields: ['guest_count'], title: 'Câți invitați aștepți?', hint: 'Îți completăm noi cererile de ofertă.' },
    { key: 'services', fields: ['category_ids'], title: 'Ce servicii cauți?', hint: 'Alege oricâte. Din ele facem planul tău.' },
    { key: 'budget', fields: ['budget_tier'], title: 'Ce nivel de preț preferi?', hint: 'Comparat cu alte anunțuri din aceeași categorie.' },
    { key: 'priority', fields: ['priority'], title: 'Ce contează cel mai mult?', hint: 'După asta ordonăm recomandările.' },
    { key: 'notify', fields: ['notify_frequency'], title: 'Cât de des să te anunțăm?', hint: 'Anunțuri noi și remindere, numai pentru evenimentul tău.' },
];

const current = ref(0);
const step = computed(() => steps[current.value]);
const isLast = computed(() => current.value === steps.length - 1);
const answered = computed(() => step.value.fields.some((field) => {
    const value = form[field];
    return Array.isArray(value) ? value.length > 0 : !!value;
}));
const errors = computed(() => Object.values(form.errors));

const typeIcons = {
    nunta: IconHeart, botez: IconSparkle, aniversare: IconGift, corporate: IconBriefcase,
    'petrecere-privata': IconUsersGroup, concert: IconMusicNote, altul: IconDotsThree,
};

const singleChoices = {
    budget: {
        field: 'budget_tier',
        options: [
            { value: 'economic', label: 'Economic', text: 'Caut prețuri cât mai bune' },
            { value: 'echilibrat', label: 'Echilibrat', text: 'Raport bun între preț și calitate' },
            { value: 'premium', label: 'Premium', text: 'Vreau tot ce e mai bun' },
        ],
    },
    priority: {
        field: 'priority',
        options: [
            { value: 'price', label: 'Prețul', text: 'Să mă încadrez în buget' },
            { value: 'reviews', label: 'Recenziile', text: 'Ce spun alți clienți' },
            { value: 'availability', label: 'Disponibilitatea', text: 'Să fie liberi la data mea' },
        ],
    },
    notify: {
        field: 'notify_frequency',
        options: [
            { value: 'daily', label: 'Zilnic', text: 'Cel mult un mesaj pe zi' },
            { value: 'weekly', label: 'Săptămânal', text: 'Un rezumat pe săptămână' },
            { value: 'never', label: 'Deloc', text: 'Mă uit singur în cont' },
        ],
    },
};

const { goBack } = useAppScreen();

// Tapping a chosen answer again clears it.
const pick = (field, value) => {
    form[field] = form[field] === value ? null : value;
};

const toggleCategory = (id) => {
    form.category_ids = form.category_ids.includes(id)
        ? form.category_ids.filter((chosen) => chosen !== id)
        : [...form.category_ids, id];
};

const dateMode = ref(props.answers.date_precision ?? 'day');
const setDateMode = (mode) => {
    if (mode === dateMode.value) return;
    dateMode.value = mode;
    form.event_date = null;
};
const exactDate = computed({
    get: () => (dateMode.value === 'day' ? form.event_date ?? '' : ''),
    set: (value) => { form.event_date = value || null; },
});
const today = new Date();
const months = Array.from({ length: 36 }, (_, offset) => {
    const date = new Date(today.getFullYear(), today.getMonth() + offset, 1);
    return {
        value: `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-01`,
        label: date.toLocaleDateString('ro-RO', { month: 'long', year: 'numeric' }),
    };
});

const save = (extra = {}, onSuccess = () => {}) => {
    form.transform((data) => ({
        ...data,
        date_precision: data.event_date ? dateMode.value : null,
        ...extra,
    })).put(route('my-event.update'), { preserveState: true, preserveScroll: true, onSuccess });
};

const next = () => {
    if (isLast.value) {
        save({ finish: true });
        return;
    }
    save({}, () => { current.value += 1; });
};

const back = () => {
    form.clearErrors();
    current.value -= 1;
};

const leave = () => save({ leave: true });

const card = (selected) => [
    'pressable relative flex w-full items-center gap-4 rounded-3xl border-2 bg-white p-4 text-left transition',
    selected ? 'border-primary shadow-ivt-soft' : 'border-ivt-ink/15 shadow-ivt-soft',
];
</script>

<template>
    <Head title="Evenimentul meu" />

    <div class="flex min-h-[100dvh] flex-col bg-ivt-paper font-invita text-ivt-ink">
        <header class="sticky top-0 z-10 bg-gradient-to-br from-primary-deep via-primary to-ivt-blue px-5 pb-6 pt-[max(1rem,env(safe-area-inset-top))] text-white">
            <div class="mx-auto max-w-xl">
                <div class="flex items-center justify-between gap-3">
                    <!-- On the first step there is no previous question, so it leaves the wizard. -->
                    <button type="button" class="pressable -ml-2 flex h-10 w-10 items-center justify-center rounded-full bg-white/10" aria-label="Înapoi" @click="current ? back() : goBack()">
                        <IconCaretLeft class="h-5 w-5" />
                    </button>
                    <button type="button" class="pressable rounded-full bg-white/10 px-4 py-2 text-[13px] font-semibold ring-1 ring-white/20" :disabled="form.processing" @click="leave">
                        {{ completed ? 'Închide' : 'Completez mai târziu' }}
                    </button>
                </div>

                <div class="mt-4 flex gap-1.5" role="progressbar" aria-valuemin="1" :aria-valuemax="steps.length" :aria-valuenow="current + 1">
                    <span v-for="(item, index) in steps" :key="item.key" class="h-1.5 flex-1 rounded-full transition-colors" :class="index <= current ? 'bg-ivt-accent-bright' : 'bg-white/20'" />
                </div>

                <p class="mt-4 text-[12px] font-semibold uppercase tracking-widest text-white/60">Pasul {{ current + 1 }} din {{ steps.length }}</p>
                <h1 class="mt-1 font-display text-[32px] !font-extrabold leading-tight text-white">{{ step.title }}</h1>
                <p class="mt-2 text-[14px] text-white/80">{{ step.hint }}</p>
            </div>
        </header>

        <main class="mx-auto w-full max-w-xl flex-1 px-4 py-6">
            <Transition mode="out-in" enter-from-class="opacity-0 translate-x-4" leave-to-class="opacity-0 -translate-x-4" enter-active-class="transition duration-200" leave-active-class="transition duration-150">
                <div :key="step.key">
                    <div v-if="step.key === 'type'" class="grid grid-cols-2 gap-3">
                        <input v-model="form.name" type="text" maxlength="60" placeholder="Nume (opțional), ex. Botezul Mariei" aria-label="Numele evenimentului" class="col-span-2 w-full rounded-3xl border-2 border-ivt-ink/15 bg-white px-5 py-4 text-[15px] shadow-ivt-soft focus:border-primary focus:ring-primary" />
                        <button v-for="type in eventTypes" :key="type.value" type="button" :class="card(form.event_type === type.value)" class="!flex-col !items-center !gap-3 !py-6 !text-center" :aria-pressed="form.event_type === type.value" @click="pick('event_type', type.value)">
                            <component :is="typeIcons[type.value] ?? IconCalendarDays" class="h-8 w-8 text-primary" />
                            <span class="text-[14px] font-bold">{{ type.label }}</span>
                        </button>
                    </div>

                    <div v-else-if="step.key === 'date'" class="space-y-4">
                        <div class="grid grid-cols-3 gap-1 rounded-full bg-ivt-paper-2 p-1">
                            <button v-for="mode in [{ value: 'day', label: 'Știu data' }, { value: 'month', label: 'Doar luna' }, { value: 'unknown', label: 'Încă nu știu' }]" :key="mode.value" type="button" class="rounded-full px-2 py-2.5 text-[13px] font-bold transition" :class="dateMode === mode.value ? 'bg-primary text-white' : 'text-ivt-ink-soft'" @click="setDateMode(mode.value)">
                                {{ mode.label }}
                            </button>
                        </div>
                        <DatePickerModal v-if="dateMode === 'day'" v-model="exactDate" title="Data evenimentului" placeholder="Alege data" :min-date="today" button-class="w-full rounded-3xl border-2 border-ivt-ink/15 bg-white px-5 py-4 text-left text-[15px] shadow-ivt-soft" />
                        <div v-else-if="dateMode === 'month'" class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <button v-for="month in months" :key="month.value" type="button" class="pressable rounded-2xl border-2 bg-white px-3 py-3 text-[13px] font-semibold capitalize" :class="form.event_date === month.value ? 'border-primary text-primary' : 'border-ivt-ink/15 shadow-ivt-soft'" @click="pick('event_date', month.value)">
                                {{ month.label }}
                            </button>
                        </div>
                        <p v-else class="rounded-3xl bg-white p-5 text-[14px] text-ivt-ink-soft shadow-ivt-soft">Nicio problemă. Poți adăuga data oricând, din „Evenimentul meu”.</p>
                    </div>

                    <CountyLocalitySelect v-else-if="step.key === 'place'" v-model:county-id="form.county_id" v-model:locality-id="form.locality_id" :counties="counties" />

                    <div v-else-if="step.key === 'guests'" class="space-y-3">
                        <button v-for="count in guestCounts" :key="count" type="button" :class="card(form.guest_count === count)" :aria-pressed="form.guest_count === count" @click="pick('guest_count', count)">
                            <IconUsersGroup class="h-6 w-6 text-primary" />
                            <span class="text-[15px] font-bold">{{ count }}</span>
                        </button>
                    </div>

                    <div v-else-if="step.key === 'services'" class="grid grid-cols-3 gap-2.5">
                        <button v-for="category in categories" :key="category.id" type="button" :class="card(form.category_ids.includes(category.id))" class="!min-w-0 !flex-col !items-center !gap-2 !px-2 !text-center" :aria-pressed="form.category_ids.includes(category.id)" @click="toggleCategory(category.id)">
                            <component :is="categoryIcon(category.slug)" class="h-7 w-7 text-primary" stroke-width="1.6" />
                            <span class="w-full break-words text-[12px] font-semibold leading-tight">{{ category.name }}</span>
                            <span v-if="form.category_ids.includes(category.id)" class="absolute right-2 top-2 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-white">
                                <IconCheck class="h-3 w-3" />
                            </span>
                        </button>
                    </div>

                    <div v-else class="space-y-3">
                        <button v-for="option in singleChoices[step.key].options" :key="option.value" type="button" :class="card(form[singleChoices[step.key].field] === option.value)" :aria-pressed="form[singleChoices[step.key].field] === option.value" @click="pick(singleChoices[step.key].field, option.value)">
                            <span>
                                <span class="block text-[16px] font-bold">{{ option.label }}</span>
                                <span class="block text-[13px] text-ivt-ink-soft">{{ option.text }}</span>
                            </span>
                        </button>
                    </div>
                </div>
            </Transition>

            <p v-for="error in errors" :key="error" class="mt-3 text-[13px] font-medium text-danger-500" role="alert">{{ error }}</p>
        </main>

        <footer class="sticky bottom-0 bg-ivt-paper/90 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur">
            <button type="button" class="btn-brand pressable mx-auto block w-full max-w-xl rounded-[18px] py-4 text-[15px] font-bold disabled:opacity-60" :disabled="form.processing" @click="next">
                {{ isLast ? 'Gata, arată-mi recomandările' : answered ? 'Continuă' : 'Sari peste întrebare' }}
            </button>
        </footer>
    </div>
</template>
