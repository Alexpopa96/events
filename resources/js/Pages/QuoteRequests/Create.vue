<script setup>
import RichTextEditor from '@/Components/RichTextEditor.vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { useToast } from 'vue-toastification';
import { IconCaretRight, IconCaretLeft, IconMagnifyingGlass, IconUsersGroup, IconHeart, IconSparkle, IconGift, IconBriefcase, IconMusicNote, IconDotsThree, IconPhone, IconChats, IconEnvelope, IconCalendarDays, IconCheck, IconCircleNotch, IconMapPin, IconUsers, IconMoney, IconUser, IconPencil, IconTag } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import CountyLocalitySelect from '@/Components/CountyLocalitySelect.vue';
import ModalSelect from '@/Components/ModalSelect.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const toast = useToast();
const page = usePage();

const props = defineProps({
    categories: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    eventTypes: { type: Array, default: () => [] },
    prefill: { type: [Object, Array], default: () => ({}) },
});

const steps = [
    { title: 'Despre eveniment', subtitle: 'Tip, locație și dată' },
    { title: 'Ce servicii cauți', subtitle: 'Servicii și detalii' },
    { title: 'Buget & preferințe', subtitle: 'Opțional' },
    { title: 'Informații de contact', subtitle: 'Cum te pot contacta' },
    { title: 'Verificare & publicare', subtitle: 'Ultimul pas' },
];
const currentStep = ref(0);
const wizardSection = ref(null);
const furthestStep = ref(0);

// Looks for the built-in types; the list itself comes from the admin's nomenclature.
const eventTypeLooks = {
    nunta: { subtitle: 'Ceremonie și petrecere', icon: IconHeart },
    botez: { subtitle: 'Ceremonie și petrecere', icon: IconSparkle },
    aniversare: { subtitle: 'Zi de naștere, jubileu', icon: IconGift },
    corporate: { subtitle: 'Eveniment de companie', icon: IconBriefcase },
    'petrecere-privata': { subtitle: 'Reuniune sau sesiune foto', icon: IconUsersGroup },
    concert: { subtitle: 'Spectacol sau festival', icon: IconMusicNote },
    altul: { subtitle: 'Alt tip de eveniment', icon: IconDotsThree },
};
const eventTypes = computed(() => props.eventTypes.map((type) => ({ icon: IconCalendarDays, ...type, ...eventTypeLooks[type.value] })));

const guestCountOptions = ['Sub 50', '50 - 100', '100 - 200', 'Peste 200'];

const preferenceOptions = [
    { value: 'Preț competitiv', desc: 'Vreau oferte în bugetul stabilit' },
    { value: 'Experiență dovedită', desc: 'Portofoliu bogat, ani de activitate' },
    { value: 'Disponibilitate rapidă', desc: 'Răspuns și confirmare în cel mai scurt timp' },
    { value: 'Recenzii excelente', desc: 'Rating minim 4.5 din partea altor clienți' },
];

const budgetChips = [
    { label: 'Sub 1.500 lei', min: 0, max: 1500 },
    { label: '1.500 – 3.000 lei', min: 1500, max: 3000 },
    { label: '3.000 – 5.000 lei', min: 3000, max: 5000 },
    { label: 'Peste 5.000 lei', min: 5000, max: '' },
];

const contactMethods = [
    { value: 'Telefon', icon: IconPhone },
    { value: 'WhatsApp', icon: IconChats },
    { value: 'Email', icon: IconEnvelope },
];

const DRAFT_KEY = 'quote-request-draft';

const MAX_CATEGORIES = 5;

const form = useForm({
    category_ids: [],
    title: '',
    message: '',
    event_type: '',
    event_date: '',
    county_id: null,
    locality_id: null,
    guest_count: '',
    budget_range: '',
    category_budgets: {},
    preferences: [],
    notes: '',
    name: page.props.auth.user.name,
    email: page.props.auth.user.email,
    phone: '',
    contact_method: 'Telefon',
    platform_only: false,
    terms: false,
});

const categorySearch = ref('');
const filteredCategories = computed(() => {
    const term = categorySearch.value.trim().toLowerCase();
    if (!term) return props.categories;
    return props.categories.filter((category) => category.name.toLowerCase().includes(term));
});

const flexibleDate = ref(false);
watch(flexibleDate, (flexible) => {
    if (flexible) form.event_date = '';
});

// Only the composed string lands in form.budget_range (what the backend
// stores), so a restored draft shows the right text even though these two
// inputs themselves reset to blank.
const budgetMin = ref('');
const budgetMax = ref('');
watch([budgetMin, budgetMax], () => {
    if (!budgetMin.value && !budgetMax.value) {
        form.budget_range = '';
        return;
    }
    form.budget_range = `${budgetMin.value || '0'} – ${budgetMax.value || '∞'} lei`;
});
const applyBudgetChip = (chip) => {
    budgetMin.value = chip.min;
    budgetMax.value = chip.max;
};

// A package can carry one budget for every service, or a separate one for each
// (e.g. photo 3.000 lei, DJ 1.500 lei). Only the composed strings are sent.
const perService = ref(false);
const serviceBudgets = ref({});
const serviceBudget = (id) => (serviceBudgets.value[id] ??= { min: '', max: '' });
const applyServiceChip = (id, chip) => {
    const entry = serviceBudget(id);
    entry.min = chip.min;
    entry.max = chip.max;
};
const composeBudget = (min, max) => (!min && !max ? '' : `${min || '0'} – ${max || '∞'} lei`);
watch([serviceBudgets, perService, () => form.category_ids], () => {
    if (!perService.value || form.category_ids.length < 2) {
        form.category_budgets = {};
        return;
    }
    form.category_budgets = Object.fromEntries(
        form.category_ids
            .map((id) => [id, composeBudget(serviceBudgets.value[id]?.min, serviceBudgets.value[id]?.max)])
            .filter(([, range]) => range),
    );
}, { deep: true });
const categoryName = (id) => props.categories.find((c) => c.id === id)?.name ?? '';

onMounted(() => {
    // Answers from "Evenimentul meu" come first; a saved draft overrides them.
    Object.entries(props.prefill).forEach(([key, value]) => {
        form[key] = value;
    });

    const profilePhone = props.prefill.phone;
    const saved = localStorage.getItem(DRAFT_KEY);
    if (!saved) return;

    try {
        const draft = JSON.parse(saved);
        Object.keys(draft).forEach((key) => {
            if (key in form && key !== 'category_budgets') form[key] = draft[key];
        });
    } catch {
        localStorage.removeItem(DRAFT_KEY);
    }

    // A draft saved with an empty phone must not hide the number from the profile.
    if (!form.phone && profilePhone) form.phone = profilePhone;
});

const saveDraft = () => {
    const { terms, ...draft } = form.data();
    localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
};

const saveDraftManually = () => {
    saveDraft();
    toast.success('Ciornă salvată.');
};

const togglePreference = (pref) => {
    const index = form.preferences.indexOf(pref);
    if (index === -1) form.preferences.push(pref);
    else form.preferences.splice(index, 1);
};

// Characters the reader sees; the editor stores HTML.
const messageLength = computed(() => form.message.replace(/<[^>]*>/g, '').replace(/&[a-z]+;/g, ' ').length);

const stepValid = computed(() => [
    !!form.event_type && (flexibleDate.value || !!form.event_date) && !!form.county_id && !!form.locality_id,
    form.category_ids.length > 0 && !!form.title && messageLength.value > 0 && messageLength.value <= 2000,
    true,
    !!form.name && !!form.email && !!form.phone,
    true,
]);

// Bring the wizard back into view whenever the step changes, so the new
// step always starts at its top instead of wherever the previous one ended.
watch(currentStep, async () => {
    await nextTick();
    wizardSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

const goToStep = (index) => {
    if (index <= furthestStep.value) currentStep.value = index;
};

// The step where each validated field is filled in.
const stepFields = [
    ['event_type', 'event_date', 'county_id', 'locality_id', 'guest_count'],
    ['category_ids', 'title', 'message'],
    ['budget_range', 'preferences', 'notes'],
    ['name', 'email', 'phone', 'contact_method', 'platform_only'],
];

// The review step has no fields, so say what was refused and go back there.
const showServerError = (errors) => {
    const [key, message] = Object.entries(errors)[0];
    const step = stepFields.findIndex((fields) => fields.includes(key.split('.')[0]));
    if (step !== -1) currentStep.value = step;
    toast.error(message);
};

const nextStep = () => {
    if (!stepValid.value[currentStep.value]) return;
    saveDraft();

    if (currentStep.value === steps.length - 1) {
        if (!form.terms) {
            toast.error('Trebuie să accepți termenii și condițiile pentru a publica cererea.');
            return;
        }
        form.post(route('quote-requests.store'), {
            onSuccess: () => localStorage.removeItem(DRAFT_KEY),
            onError: showServerError,
        });
        return;
    }

    currentStep.value += 1;
    furthestStep.value = Math.max(furthestStep.value, currentStep.value);
};

const prevStep = () => {
    if (currentStep.value > 0) currentStep.value -= 1;
};

const selectedCategoryNames = computed(() => props.categories
    .filter((c) => form.category_ids.includes(c.id))
    .map((c) => c.name));
const isPackage = computed(() => form.category_ids.length > 1);

const toggleCategory = (categoryId) => {
    const index = form.category_ids.indexOf(categoryId);
    if (index !== -1) {
        form.category_ids.splice(index, 1);
        return;
    }
    if (form.category_ids.length >= MAX_CATEGORIES) return;
    form.category_ids.push(categoryId);
};
const eventTypeLabel = computed(() => eventTypes.value.find((t) => t.value === form.event_type)?.label ?? '–');
const eventDateLabel = computed(() => {
    if (flexibleDate.value) return 'Flexibilă';
    if (!form.event_date) return '–';
    return new Intl.DateTimeFormat('ro-RO', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(form.event_date));
});

// Kept in sync with CountyLocalitySelect's own AJAX-loaded list, purely so
// the review step can display the locality name (the component itself only
// exposes the selected id via v-model).
const localityOptions = ref([]);
watch(() => form.county_id, async (countyId) => {
    localityOptions.value = [];
    if (!countyId) return;
    const { data } = await axios.get('/localitati', { params: { judet_id: countyId } });
    localityOptions.value = data;
});

const countyName = computed(() => props.counties.find((c) => c.id === form.county_id)?.name ?? null);
const localityName = computed(() => localityOptions.value.find((l) => l.id === form.locality_id)?.name ?? null);
const locationLabel = computed(() => (localityName.value && countyName.value ? `${localityName.value}, ${countyName.value}` : '–'));

watch(
    () => [form.category_ids, form.title, form.message, form.event_type, form.event_date, form.county_id, form.locality_id, form.guest_count, form.budget_range, form.category_budgets, form.preferences, form.notes, form.phone, form.contact_method, form.platform_only],
    saveDraft,
    { deep: true },
);

const summaryRows = computed(() => [
    { label: isPackage.value ? 'Servicii' : 'Serviciu', icon: IconTag, step: 1, chips: selectedCategoryNames.value.length ? selectedCategoryNames.value : null, value: '–' },
    { label: 'Invitați', icon: IconUsers, step: 0, value: form.guest_count || 'Nespecificat' },
    { label: 'Buget', icon: IconMoney, step: 2, value: Object.keys(form.category_budgets).length ? Object.entries(form.category_budgets).map(([id, range]) => `${categoryName(Number(id))}: ${range}`).join(' · ') : (form.budget_range || 'Nespecificat') },
    { label: 'Preferințe', icon: IconSparkle, step: 2, value: form.preferences.length ? form.preferences.join(', ') : 'Niciuna selectată' },
    { label: 'Contact', icon: IconUser, step: 3, value: [form.name, form.phone, form.contact_method].filter(Boolean).join(' · ') || '–' },
]);

const progressPercent = computed(() => ((currentStep.value + 1) / steps.length) * 100);

const fieldClasses = 'block w-full rounded-xl border border-ivt-line bg-white px-4 py-3 text-[14.5px] text-ivt-ink outline-none transition-colors duration-150 focus:border-ivt-blue focus:ring-2 focus:ring-ivt-blue/20 max-lg:min-h-[54px] max-lg:rounded-2xl max-lg:border-ivt-ink/[0.12] max-lg:py-3.5 max-lg:shadow-sm max-lg:shadow-ivt-ink/5 max-lg:placeholder:text-[17px] max-lg:focus:border-primary max-lg:focus:ring-4 max-lg:focus:ring-primary/10';
const minDate = new Date(Date.now() + 86400000);
</script>

<template>
    <Head title="Publică o cerere de ofertă — EventsHub" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- PAGE HERO -->
            <!-- Phones: slim progress bar under the app bar, no banner. -->
            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-4 pb-3 pt-3 backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="min-w-0 truncate text-[16px] font-bold text-ivt-ink">{{ steps[currentStep].title }}</p>
                        <p class="flex-none text-[14px] font-semibold tabular-nums text-ivt-ink-faint">{{ currentStep + 1 }}/{{ steps.length }} · gratuit</p>
                    </div>
                    <div class="mt-2 flex gap-1.5">
                        <button
                            v-for="(step, index) in steps"
                            :key="step.title"
                            type="button"
                            class="flex-1 py-1"
                            :disabled="index > furthestStep"
                            :aria-label="`Pasul ${index + 1}: ${step.title}`"
                            :aria-current="index === currentStep ? 'step' : undefined"
                            @click="goToStep(index)"
                        >
                            <span class="block h-1.5 rounded-full transition-colors duration-300" :class="index < currentStep ? 'bg-primary' : index === currentStep ? 'bg-gradient-to-r from-primary to-ivt-blue' : index <= furthestStep ? 'bg-primary/30' : 'bg-ivt-paper-3'" />
                        </button>
                    </div>
                </div>
            </div>

            <section class="hidden lg:block relative pb-2 pt-6">
                <div class="pointer-events-none absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_bottom,#000_55%,transparent)]">
                    <div class="absolute -left-40 -top-40 h-[520px] w-[520px] rounded-full bg-primary/15 blur-3xl animate-float-slow" />
                    <div class="absolute -right-32 top-10 h-[460px] w-[460px] rounded-full bg-ivt-blue/15 blur-3xl animate-float-slower" />
                    <div class="absolute bottom-0 left-1/3 h-[320px] w-[320px] rounded-full bg-ivt-accent-bright/15 blur-3xl animate-float-slower" />
                    <div
                        class="absolute inset-0 opacity-[0.35]"
                        style="background-image: radial-gradient(rgba(11,16,32,0.12) 1px, transparent 1px); background-size: 22px 22px; mask-image: radial-gradient(ellipse 70% 60% at 30% 30%, #000 30%, transparent 75%);"
                    />
                </div>

                <div class="relative mx-auto max-w-[1600px] px-6 lg:px-8">
                    <nav class="flex flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                        <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span>Cereri de ofertă</span>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="text-ivt-ink-soft">Publică o cerere</span>
                    </nav>

                    <div class="mt-5">
                        <h1 class="text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink sm:text-[44px] lg:text-[52px]">
                            Spune-ne ce cauți,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">furnizorii vin la tine.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-4 max-w-[520px] text-[15.5px] leading-relaxed text-ivt-ink-soft">
                            Cererea ta va fi vizibilă furnizorilor din categoria și zona aleasă, iar cei potriviți te contactează direct — tu alegi cu cine discuți mai departe.
                        </p>

                        <!-- Mobile progress -->
                        <div class="mt-8 max-w-[520px] lg:hidden">
                            <div class="h-1.5 overflow-hidden rounded-full bg-ivt-paper-3">
                                <div class="h-full rounded-full bg-gradient-to-r from-ivt-blue to-primary transition-all duration-300" :style="{ width: progressPercent + '%' }" />
                            </div>
                            <p class="mt-2 text-[12.5px] text-ivt-ink-faint">Pasul {{ currentStep + 1 }} din {{ steps.length }} — {{ steps[currentStep].title }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- WIZARD -->
            <section ref="wizardSection" class="scroll-mt-16 lg:scroll-mt-28 pb-2 pt-4 lg:pb-28">
                <div class="mx-auto grid max-w-[1600px] grid-cols-1 gap-10 px-3 sm:px-6 lg:grid-cols-[250px_1fr] lg:px-8">

                    <!-- STEPPER -->
                    <aside class="hidden flex-col lg:sticky lg:top-32 lg:flex">
                        <div v-for="(step, index) in steps" :key="step.title" class="relative flex gap-3.5 py-3.5">
                            <span v-if="index < steps.length - 1" class="absolute bottom-[-14px] left-[15px] top-11 w-px" :class="index < currentStep ? 'bg-ivt-accent-bright' : 'bg-ivt-line'" />

                            <button
                                type="button"
                                :disabled="index > furthestStep"
                                @click="goToStep(index)"
                                class="flex flex-1 items-start gap-3.5 text-left"
                                :class="index > furthestStep ? 'cursor-not-allowed' : 'cursor-pointer'"
                            >
                                <span
                                    class="z-10 flex h-8 w-8 flex-none items-center justify-center rounded-full border text-[13px] font-bold transition-colors duration-150"
                                    :class="index === currentStep
                                        ? 'border-ivt-ink bg-ivt-ink text-white'
                                        : index < currentStep
                                            ? 'border-ivt-accent-bright bg-ivt-accent-bright text-ivt-accent-ink'
                                            : 'border-ivt-line bg-white text-ivt-ink-faint'"
                                >
                                    <IconCheck v-if="index < currentStep" class="h-4 w-4" />
                                    <template v-else>{{ index + 1 }}</template>
                                </span>
                                <span class="min-w-0 pt-0.5">
                                    <span class="block text-sm font-semibold" :class="index === currentStep ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ step.title }}</span>
                                    <span class="block text-xs text-ivt-ink-faint">{{ step.subtitle }}</span>
                                </span>
                            </button>
                        </div>
                    </aside>

                    <!-- PANEL -->
                    <div class="min-w-0 lg:rounded-[22px] lg:border lg:border-ivt-line lg:bg-white lg:p-10 lg:shadow-ivt-soft">
                        <form novalidate @submit.prevent="nextStep">
                            <p v-if="[0, 1, 3].includes(currentStep)" class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-danger-50 px-3 py-1 text-[12.5px] font-semibold text-danger-700"><span class="text-danger-500">*</span> Câmpurile marcate sunt obligatorii</p>

                            <!-- STEP 1 -->
                            <template v-if="currentStep === 1">
                                <p class="hidden text-xs font-bold uppercase tracking-[0.08em] text-ivt-teal lg:block">Pasul 2 din 5</p>
                                <h2 class="font-display text-2xl font-medium text-ivt-ink max-lg:text-[28px] max-lg:leading-tight max-lg:font-extrabold lg:mt-2">Ce servicii cauți?</h2>
                                <p class="mt-2 max-w-lg text-[14.5px] text-ivt-ink-soft max-lg:text-[16px] max-lg:leading-relaxed">Alege una sau mai multe categorii pentru același eveniment — ex. fotograf, DJ și locație pentru aceeași nuntă — și publicăm câte o cerere pentru fiecare, către furnizorii potriviți.</p>

                                <div class="mt-7 space-y-4 [&>div]:rounded-[24px] [&>div]:bg-ivt-paper-2 [&>div]:p-4 lg:[&>div]:p-6">
                                    <div>
                                        <div class="mb-2.5 flex items-baseline justify-between">
                                            <label class="block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft">Categorii<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                            <span class="text-xs text-ivt-ink-faint">{{ form.category_ids.length }} / {{ MAX_CATEGORIES }} selectate</span>
                                        </div>
                                        <div class="relative mb-4">
                                            <IconMagnifyingGlass class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                                            <input v-model="categorySearch" type="text" placeholder="Caută o categorie…" :class="[fieldClasses, 'pl-11']" />
                                        </div>
                                        <div class="grid grid-cols-3 gap-2.5">
                                            <label
                                                v-for="category in filteredCategories"
                                                :key="category.id"
                                                class="relative"
                                                :class="form.category_ids.includes(category.id) || form.category_ids.length < MAX_CATEGORIES ? 'cursor-pointer' : 'cursor-not-allowed opacity-40'"
                                            >
                                                <input
                                                    type="checkbox"
                                                    :checked="form.category_ids.includes(category.id)"
                                                    :disabled="!form.category_ids.includes(category.id) && form.category_ids.length >= MAX_CATEGORIES"
                                                    class="peer sr-only"
                                                    @change="toggleCategory(category.id)"
                                                />
                                                <span class="flex h-full flex-col items-center gap-2 rounded-xl border border-ivt-line px-2.5 py-4 text-center transition-all duration-150 peer-checked:-translate-y-0.5 peer-checked:border-ivt-blue peer-checked:bg-ivt-paper-2 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-ivt-blue max-lg:rounded-[22px] max-lg:bg-white max-lg:shadow-ivt-soft max-lg:peer-checked:border-primary max-lg:peer-checked:bg-primary/[0.07] max-lg:peer-checked:ring-2 max-lg:peer-checked:ring-primary">
                                                    <span v-if="form.category_ids.includes(category.id)" class="absolute right-2 top-2 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-white lg:hidden"><IconCheck class="h-3 w-3" /></span>
                                                    <span class="max-lg:flex max-lg:h-12 max-lg:w-12 max-lg:items-center max-lg:justify-center max-lg:rounded-2xl max-lg:bg-primary/10">
                                                        <component :is="categoryIcon(category.slug)" class="h-[22px] w-[22px] text-primary" stroke-width="1.4" />
                                                    </span>
                                                    <span class="text-[12.5px] font-semibold text-ivt-ink">{{ category.name }}</span>
                                                </span>
                                            </label>
                                        </div>
                                        <p v-if="form.category_ids.length >= MAX_CATEGORIES" class="mt-2.5 text-xs text-ivt-ink-faint">Ai atins limita de {{ MAX_CATEGORIES }} categorii pentru o singură cerere.</p>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">{{ isPackage ? 'Titlul evenimentului' : 'Titlul cererii' }}<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                        <input
                                            v-model="form.title"
                                            type="text"
                                            maxlength="150"
                                            :placeholder="isPackage ? 'Ex. Nuntă Ana & Vlad, 15 iunie' : 'Ex. Caut fotograf pentru nuntă în Cluj'"
                                            :class="fieldClasses"
                                        />
                                        <p class="mt-1.5 text-xs text-ivt-ink-faint">
                                            {{ isPackage ? 'Un titlu care descrie evenimentul — va apărea pe fiecare din cele ' + form.category_ids.length + ' cereri.' : 'Un titlu scurt și clar — apare primul în lista văzută de furnizori.' }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Descriere<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                        <RichTextEditor v-model="form.message" compact placeholder="Stil dorit, durata evenimentului, cerințe speciale…" class="max-lg:rounded-2xl max-lg:border-ivt-ink/[0.12]" />
                                        <p class="mt-1 text-right text-xs text-ivt-ink-faint/80">{{ messageLength }}/2000</p>
                                    </div>
                                </div>
                            </template>

                            <!-- STEP 2 -->
                            <template v-else-if="currentStep === 0">
                                <p class="hidden text-xs font-bold uppercase tracking-[0.08em] text-ivt-teal lg:block">Pasul 1 din 5</p>
                                <h2 class="font-display text-2xl font-medium text-ivt-ink max-lg:text-[28px] max-lg:leading-tight max-lg:font-extrabold lg:mt-2">Despre eveniment</h2>
                                <p class="mt-2 max-w-lg text-[14.5px] text-ivt-ink-soft max-lg:text-[16px] max-lg:leading-relaxed">Aceste detalii ajută furnizorii să vadă rapid dacă sunt disponibili și potriviți.</p>

                                <div class="mt-7 space-y-4 [&>div]:rounded-[24px] [&>div]:bg-ivt-paper-2 [&>div]:p-4 lg:[&>div]:p-6">
                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Tip eveniment<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                        <div class="grid grid-cols-3 gap-2 lg:gap-3">
                                            <label v-for="type in eventTypes" :key="type.value" class="relative cursor-pointer">
                                                <input v-model="form.event_type" type="radio" name="eventType" :value="type.value" class="peer sr-only" />
                                                <span class="flex h-full flex-col gap-2.5 rounded-2xl border border-ivt-line p-5 max-lg:rounded-[22px] max-lg:bg-white max-lg:p-3 max-lg:shadow-ivt-soft max-lg:peer-checked:border-primary max-lg:peer-checked:bg-primary/[0.07] max-lg:peer-checked:ring-2 max-lg:peer-checked:ring-primary transition-all duration-150 peer-checked:-translate-y-0.5 peer-checked:border-ivt-blue peer-checked:bg-ivt-paper-2 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-ivt-blue">
                                                    <component :is="type.icon" class="h-[26px] w-[26px] text-primary" stroke-width="1.4" />
                                                    <span class="break-words text-[14.5px] font-semibold text-ivt-ink max-lg:text-[13px] max-lg:leading-tight">{{ type.label }}</span>
                                                    <span class="text-xs text-ivt-ink-faint max-lg:hidden">{{ type.subtitle }}</span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Locația evenimentului<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                        <CountyLocalitySelect v-model:county-id="form.county_id" v-model:locality-id="form.locality_id" :counties="counties" button-class="max-lg:min-h-[54px] max-lg:rounded-2xl max-lg:border-ivt-ink/[0.12] max-lg:text-[14.5px] max-lg:shadow-sm max-lg:shadow-ivt-ink/5" />
                                    </div>

                                    <div class="grid gap-6 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Data evenimentului<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                            <DatePickerModal
                                                v-model="form.event_date"
                                                title="Data evenimentului"
                                                placeholder="Selectează data evenimentului"
                                                :min-date="minDate"
                                                :disabled="flexibleDate"
                                                :button-class="fieldClasses"
                                            />
                                            <label class="mt-3 flex items-center gap-2.5 text-[13.5px] text-ivt-ink-soft">
                                                <input v-model="flexibleDate" type="checkbox" class="h-[15px] w-[15px] rounded border-ivt-line text-primary focus:ring-primary/30" />
                                                Data este flexibilă / încă nu am stabilit-o
                                            </label>
                                        </div>

                                        <div>
                                            <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Număr aproximativ de invitați</label>
                                            <ModalSelect
                                                v-model="form.guest_count"
                                                :options="guestCountOptions"
                                                title="Număr aproximativ de invitați"
                                                placeholder="Selectează numărul invitaților"
                                                clear-label="Nespecificat"
                                                :button-class="fieldClasses"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- STEP 3 -->
                            <template v-else-if="currentStep === 2">
                                <p class="hidden text-xs font-bold uppercase tracking-[0.08em] text-ivt-teal lg:block">Pasul 3 din 5</p>
                                <h2 class="font-display text-2xl font-medium text-ivt-ink max-lg:text-[28px] max-lg:leading-tight max-lg:font-extrabold lg:mt-2">Buget & preferințe <span class="ml-1 align-middle rounded-full bg-ivt-paper-3 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-ivt-ink-faint">opțional</span></h2>
                                <p class="mt-2 max-w-lg text-[14.5px] text-ivt-ink-soft max-lg:text-[16px] max-lg:leading-relaxed">Un buget orientativ ajută furnizorii să îți trimită oferte relevante, fără timp pierdut.</p>

                                <div class="mt-7 space-y-4 [&>div]:rounded-[24px] [&>div]:bg-ivt-paper-2 [&>div]:p-4 lg:[&>div]:p-6">
                                    <div v-if="isPackage">
                                        <label class="flex cursor-pointer items-center justify-between gap-4">
                                            <span>
                                                <span class="block text-[15px] font-bold text-ivt-ink">Buget separat pentru fiecare serviciu</span>
                                                <span class="mt-0.5 block text-[13px] text-ivt-ink-soft">Ex. 3.000 lei pentru foto și 1.500 lei pentru DJ.</span>
                                            </span>
                                            <input v-model="perService" type="checkbox" class="peer sr-only" />
                                            <span class="relative h-7 w-12 flex-none rounded-full bg-ivt-line transition-colors peer-checked:bg-primary after:absolute after:left-0.5 after:top-0.5 after:h-6 after:w-6 after:rounded-full after:bg-white after:shadow after:transition-transform after:content-[''] peer-checked:after:translate-x-5" aria-hidden="true" />
                                        </label>
                                    </div>

                                    <template v-if="isPackage && perService">
                                        <div v-for="id in form.category_ids" :key="id">
                                            <label class="mb-2.5 flex items-center gap-2 text-[14.5px] font-bold text-ivt-ink">
                                                <component :is="categoryIcon(categories.find((c) => c.id === id)?.slug)" class="h-5 w-5 text-primary" stroke-width="1.5" />
                                                {{ categoryName(id) }}
                                            </label>
                                            <div class="flex max-w-md items-center gap-3">
                                                <input v-model.number="serviceBudget(id).min" type="number" min="0" placeholder="Minim" :class="fieldClasses" />
                                                <span class="text-ivt-ink-faint">–</span>
                                                <input v-model.number="serviceBudget(id).max" type="number" min="0" placeholder="Maxim" :class="fieldClasses" />
                                            </div>
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                <button
                                                    v-for="chip in budgetChips"
                                                    :key="chip.label"
                                                    type="button"
                                                    class="rounded-full border border-ivt-line bg-white px-3.5 py-1.5 text-[12.5px] font-semibold text-ivt-ink-soft transition-colors duration-150 hover:border-primary hover:text-primary"
                                                    :class="{ '!border-primary !text-primary': serviceBudget(id).min === chip.min && serviceBudget(id).max === chip.max }"
                                                    @click="applyServiceChip(id, chip)"
                                                >
                                                    {{ chip.label }}
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Buget estimat (lei)</label>
                                        <div class="flex max-w-md items-center gap-3">
                                            <input v-model.number="budgetMin" type="number" min="0" placeholder="Minim" :class="fieldClasses" />
                                            <span class="text-ivt-ink-faint">–</span>
                                            <input v-model.number="budgetMax" type="number" min="0" placeholder="Maxim" :class="fieldClasses" />
                                        </div>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <button
                                                v-for="chip in budgetChips"
                                                :key="chip.label"
                                                type="button"
                                                @click="applyBudgetChip(chip)"
                                                class="rounded-full border border-ivt-line px-3.5 py-1.5 text-[12.5px] font-semibold text-ivt-ink-soft transition-colors duration-150 hover:border-ivt-blue hover:text-primary"
                                                :class="{ 'border-ivt-blue bg-ivt-paper-2 text-primary': budgetMin === chip.min && budgetMax === chip.max }"
                                            >
                                                {{ chip.label }}
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Ce este important pentru tine?</label>
                                        <div class="flex flex-col gap-2.5">
                                            <label v-for="pref in preferenceOptions" :key="pref.value" class="relative cursor-pointer">
                                                <input type="checkbox" :checked="form.preferences.includes(pref.value)" class="peer sr-only" @change="togglePreference(pref.value)" />
                                                <span class="flex items-center gap-3.5 rounded-xl border border-ivt-line bg-white px-4 py-3.5 max-lg:rounded-[22px] max-lg:shadow-ivt-soft max-lg:peer-checked:border-primary transition-colors duration-150 peer-checked:border-primary peer-checked:bg-white">
                                                    <span
                                                        class="flex h-5 w-5 flex-none items-center justify-center rounded-md border border-ivt-line text-transparent transition-colors duration-150 max-lg:order-last max-lg:ml-auto max-lg:h-6 max-lg:w-6 max-lg:rounded-full max-lg:border-2"
                                                        :class="{ '!border-primary bg-primary !text-white': form.preferences.includes(pref.value) }"
                                                    >
                                                        <IconCheck class="h-3.5 w-3.5" />
                                                    </span>
                                                    <span>
                                                        <span class="block text-sm font-semibold text-ivt-ink">{{ pref.value }}</span>
                                                        <span class="block text-xs text-ivt-ink-faint">{{ pref.desc }}</span>
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Alte preferințe sau detalii</label>
                                        <textarea v-model="form.notes" rows="3" maxlength="500" placeholder="Ex. prefer un stil de fotografie natural, sau am nevoie de flexibilitate pe orar…" :class="[fieldClasses, 'resize-none']" />
                                        <p class="mt-1 text-right text-xs text-ivt-ink-faint/80">{{ (form.notes ?? '').length }}/500</p>
                                    </div>
                                </div>
                            </template>

                            <!-- STEP 4 -->
                            <template v-else-if="currentStep === 3">
                                <p class="hidden text-xs font-bold uppercase tracking-[0.08em] text-ivt-teal lg:block">Pasul 4 din 5</p>
                                <h2 class="font-display text-2xl font-medium text-ivt-ink max-lg:text-[28px] max-lg:leading-tight max-lg:font-extrabold lg:mt-2">Informații de contact</h2>
                                <p class="mt-2 max-w-lg text-[14.5px] text-ivt-ink-soft max-lg:text-[16px] max-lg:leading-relaxed">Aceste date sunt vizibile doar furnizorilor care răspund la cererea ta.</p>

                                <div class="mt-7 space-y-4 [&>div]:rounded-[24px] [&>div]:bg-ivt-paper-2 [&>div]:p-4 lg:[&>div]:p-6">
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Nume complet<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                            <input v-model="form.name" type="text" placeholder="Ex. Ioana Popescu" :class="fieldClasses" />
                                        </div>
                                        <div>
                                            <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Telefon<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                            <input v-model="form.phone" type="tel" placeholder="Ex. 0712 345 678" :class="fieldClasses" />
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Email<span class="text-danger-500" aria-hidden="true"> *</span></label>
                                        <input v-model="form.email" type="email" placeholder="Ex. ioana@email.com" :class="fieldClasses" />
                                    </div>

                                    <div>
                                        <label class="mb-2.5 block text-[12.5px] font-bold uppercase tracking-[0.06em] text-ivt-ink-soft max-lg:text-[14.5px] max-lg:normal-case max-lg:tracking-normal max-lg:text-ivt-ink">Metodă preferată de contact</label>
                                        <div class="flex flex-wrap gap-2.5">
                                            <label v-for="method in contactMethods" :key="method.value" class="relative cursor-pointer">
                                                <input v-model="form.contact_method" type="radio" name="method" :value="method.value" class="peer sr-only" />
                                                <span class="flex items-center gap-2 rounded-full border border-ivt-line bg-white px-5 py-2.5 text-[13.5px] font-semibold text-ivt-ink-soft transition-all duration-150 max-lg:h-12 max-lg:px-5 peer-checked:border-primary peer-checked:bg-white peer-checked:text-primary peer-checked:ring-1 peer-checked:ring-primary">
                                                    <component :is="method.icon" class="h-4 w-4" />
                                                    {{ method.value }}
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <label class="flex items-center gap-2.5 text-[13.5px] text-ivt-ink-soft">
                                        <input v-model="form.platform_only" type="checkbox" class="h-[15px] w-[15px] rounded border-ivt-line text-primary focus:ring-primary/30" />
                                        Prefer să primesc ofertele doar prin mesaje în platformă, nu direct pe telefon
                                    </label>
                                </div>
                            </template>

                            <!-- STEP 5 -->
                            <template v-else>
                                <p class="hidden text-xs font-bold uppercase tracking-[0.08em] text-ivt-teal lg:block">Pasul 5 din 5</p>
                                <h2 class="font-display text-2xl font-medium text-ivt-ink max-lg:text-[28px] max-lg:leading-tight max-lg:font-extrabold lg:mt-2">Verifică și publică</h2>
                                <p class="mt-2 max-w-lg text-[14.5px] text-ivt-ink-soft max-lg:text-[16px] max-lg:leading-relaxed">Aruncă o ultimă privire — poți edita orice secțiune înainte de a publica cererea.</p>

                                <div class="mt-7 space-y-4">
                                    <!-- Headline card -->
                                    <div class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep via-primary to-ivt-blue p-5 text-white lg:p-6">
                                        <span class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full bg-white/10" />
                                        <span class="pointer-events-none absolute -bottom-16 right-10 h-40 w-40 rounded-full bg-primary-bright/50 blur-2xl" />
                                        <div class="relative">
                                            <p class="text-[12px] font-bold uppercase tracking-[0.1em] text-white/75">{{ isPackage ? `Pachet · ${form.category_ids.length} servicii` : 'Cererea ta' }}</p>
                                            <p class="mt-1.5 line-clamp-2 break-words font-display text-[24px] !font-extrabold leading-tight">{{ form.title || '–' }}</p>
                                            <div class="mt-4 flex flex-wrap gap-2">
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconCalendarDays class="h-4 w-4" /> {{ eventTypeLabel }} · {{ eventDateLabel }}</span>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconMapPin class="h-4 w-4" /> {{ locationLabel }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Summary rows -->
                                    <ul class="divide-y divide-ivt-line overflow-hidden rounded-[28px] bg-white ring-1 ring-ivt-line">
                                        <li v-for="row in summaryRows" :key="row.label" class="flex items-start gap-3.5 p-4 lg:px-6">
                                            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary">
                                                <component :is="row.icon" class="h-5 w-5" stroke-width="1.6" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">{{ row.label }}</p>
                                                <div v-if="row.chips" class="mt-1.5 flex flex-wrap gap-1.5">
                                                    <span v-for="chip in row.chips" :key="chip" class="rounded-full bg-ivt-paper-2 px-2.5 py-1 text-[12.5px] font-semibold text-ivt-ink">{{ chip }}</span>
                                                </div>
                                                <p v-else class="mt-0.5 break-words text-[15px] font-semibold leading-snug text-ivt-ink">{{ row.value }}</p>
                                            </div>
                                            <button type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full text-ivt-ink-faint transition-colors hover:bg-primary/10 hover:text-primary" :aria-label="`Editează ${row.label}`" @click="goToStep(row.step)">
                                                <IconPencil class="h-[18px] w-[18px]" />
                                            </button>
                                        </li>
                                    </ul>
                                    <p v-if="isPackage" class="px-1 text-[13px] leading-relaxed text-ivt-ink-faint">Se vor publica {{ form.category_ids.length }} cereri separate, una pentru fiecare categorie — vizibile fiecare doar furnizorilor din categoria ei.</p>
                                </div>

                                <div class="mt-4 flex items-start gap-3.5 rounded-[24px] bg-ivt-paper-2 p-4 lg:p-5">
                                    <input id="terms" v-model="form.terms" type="checkbox" class="mt-0.5 h-6 w-6 flex-none rounded-lg border-ivt-line text-primary focus:ring-primary/30" />
                                    <label for="terms" class="text-[13.5px] leading-relaxed text-ivt-ink-soft">
                                        Sunt de acord cu <Link :href="route('terms.show')" class="text-primary underline">Termenii și condițiile</Link> platformei și confirm că datele introduse sunt corecte. Înțeleg că EventsHub nu intermediază rezervări sau plăți.
                                    </label>
                                </div>

                                <div class="mt-4 flex items-start gap-3.5 rounded-[24px] bg-ivt-accent-bright/20 p-4 lg:p-5">
                                    <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-ivt-ink text-ivt-accent-bright"><IconCheck class="h-4 w-4" /></span>
                                    <p class="text-[13.5px] leading-relaxed text-ivt-ink-soft">
                                        <b class="text-ivt-ink">Ce urmează:</b> {{ isPackage ? `cererile tale devin vizibile imediat furnizorilor din fiecare categorie și zona aleasă` : 'cererea ta devine vizibilă imediat furnizorilor din categoria și zona aleasă' }}. Vei primi oferte direct pe metoda de contact preferată, de obicei în câteva ore.
                                    </p>
                                </div>
                            </template>

                            <button
                                v-if="currentStep === 0"
                                type="button"
                                @click="saveDraftManually"
                                class="mx-auto mt-5 block px-4 py-2 text-[13.5px] font-semibold text-ivt-ink-faint underline underline-offset-4 lg:hidden"
                            >
                                Salvează ciornă
                            </button>

                            <!-- NAV -->
                            <div class="mt-8 flex items-center justify-between gap-2 border-t border-ivt-line pt-6 max-lg:sticky max-lg:bottom-[calc(var(--tabbar-h)+0.25rem)] max-lg:z-20 max-lg:mt-3 max-lg:rounded-[26px] max-lg:border-0 max-lg:bg-white/95 max-lg:p-2 max-lg:shadow-ivt-deep max-lg:ring-1 max-lg:ring-ivt-ink/[0.06] max-lg:backdrop-blur-xl">
                                <button
                                    v-if="currentStep > 0"
                                    type="button"
                                    @click="prevStep"
                                    aria-label="Înapoi"
                                    class="max-lg:h-[52px] max-lg:w-[52px] max-lg:flex-none max-lg:justify-center max-lg:rounded-[20px] max-lg:px-0 inline-flex items-center gap-1.5 rounded-full border border-ivt-line px-6 py-3 text-sm font-semibold text-ivt-ink transition-colors duration-150 hover:border-ivt-blue hover:text-primary"
                                >
                                    <IconCaretLeft class="h-4 w-4 max-lg:h-5 max-lg:w-5" /> <span class="max-lg:hidden">Înapoi</span>
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    @click="saveDraftManually"
                                    class="max-lg:hidden inline-flex items-center gap-1.5 rounded-full border border-ivt-line px-6 py-3 text-sm font-semibold text-ivt-ink transition-colors duration-150 hover:border-ivt-blue hover:text-primary"
                                >
                                    Salvează ciornă
                                </button>

                                <span class="hidden text-[12.5px] text-ivt-ink-faint lg:inline">Pasul {{ currentStep + 1 }} din {{ steps.length }}</span>

                                <button
                                    type="submit"
                                    :disabled="!stepValid[currentStep] || form.processing"
                                    class="max-lg:!bg-brand max-lg:h-[52px] max-lg:flex-1 max-lg:justify-center max-lg:rounded-[20px] max-lg:text-[15px] max-lg:shadow-glow-primary inline-flex items-center gap-1.5 rounded-full px-6 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 disabled:pointer-events-none disabled:opacity-45 disabled:hover:translate-y-0"
                                    :class="currentStep === steps.length - 1
                                        ? 'bg-gradient-to-b from-primary-bright to-primary hover:shadow-[0_14px_28px_-12px_rgba(90,24,214,0.35)]'
                                        : 'bg-gradient-to-b from-ivt-ink-2 to-ivt-ink hover:shadow-[0_14px_28px_-12px_rgba(11,16,32,0.4)]'"
                                >
                                    <IconCircleNotch v-if="form.processing" class="h-4 w-4 animate-spin" />
                                    {{ currentStep === steps.length - 1 ? (isPackage ? 'Publică cererile' : 'Publică cererea') : (currentStep === 2 && !form.budget_range && !form.preferences.length && !form.notes ? 'Sari peste' : 'Continuă') }}
                                    <IconCaretRight v-if="!form.processing && currentStep < steps.length - 1" class="h-4 w-4" />
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
