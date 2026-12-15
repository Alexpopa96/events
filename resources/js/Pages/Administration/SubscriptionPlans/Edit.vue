<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    IconSliders,
    IconArrowDown,
    IconArrowLeft,
    IconArrowRight,
    IconArrowUp,
    IconMoney,
    IconList,
    IconMapPin,
    IconBolt,
    IconCheck,
    IconWarning,
    IconEye,
    IconListBullets,
    IconMinus,
    IconImage,
    IconPlus,
    IconPower,
    IconStack,
    IconSparkle,
    IconStar,
    IconTrash,
    IconVideoCamera,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import { fieldErrorClass } from '@/Composables/useFieldClasses';

const MAX_FEATURES = 12;

const props = defineProps({
    plan: Object,
    usage: Object,
});

const page = usePage();

// For the limits, null means unlimited.
const limits = [
    { key: 'max_listings', label: 'Anunțuri active', icon: IconStack, start: 1 },
    { key: 'max_photos_per_listing', label: 'Fotografii / anunț', icon: IconImage, start: 10 },
    { key: 'max_videos_per_listing', label: 'Videoclipuri / anunț', icon: IconVideoCamera, start: 1 },
    // Counties a listing may serve, its home one included; unlimited also allows the whole country.
    { key: 'max_service_counties', label: 'Județe deservite', icon: IconMapPin, start: 5 },
];

const text = (value) => (value === null ? null : String(value));

const form = useForm({
    name: props.plan.name,
    description: props.plan.description ?? '',
    price: String(props.plan.price),
    yearly_price: props.plan.yearly_price === null ? '' : String(props.plan.yearly_price),
    position: String(props.plan.position),
    max_listings: text(props.plan.max_listings),
    max_photos_per_listing: text(props.plan.max_photos_per_listing),
    max_videos_per_listing: text(props.plan.max_videos_per_listing),
    max_service_counties: text(props.plan.max_service_counties),
    allows_featured_placement: props.plan.allows_featured_placement,
    is_active: props.plan.is_active,
    is_highlighted: props.plan.is_highlighted,
    features: [...props.plan.features],
});

const toggleUnlimited = (limit, unlimited) => {
    form[limit.key] = unlimited ? null : String(props.plan[limit.key] ?? limit.start);
    form.clearErrors(limit.key);
};

const step = (key, delta) => {
    form[key] = String(Math.min(9999, Math.max(0, Number(form[key] || 0) + delta)));
    form.clearErrors(key);
};

const addFeature = () => form.features.push('');
const removeFeature = (index) => {
    form.features.splice(index, 1);
    form.clearErrors();
};
const moveFeature = (index, step) => {
    const [line] = form.features.splice(index, 1);
    form.features.splice(index + step, 0, line);
    form.clearErrors();
};

// Rows become draggable only while their handle is held, so text in the inputs stays selectable.
const armed = ref(null);
const dragged = ref(null);

const dragOver = (index) => {
    if (dragged.value === null || dragged.value === index) return;

    moveFeature(dragged.value, index - dragged.value);
    dragged.value = index;
};

const dragEnd = () => {
    armed.value = null;
    dragged.value = null;
};

const count = (value, one, many) => {
    const number = Number(value);
    const tail = number % 100;

    if (number === 1) return `1 ${one}`;

    return `${number} ${number === 0 || (tail >= 1 && tail <= 19) ? '' : 'de '}${many}`;
};

const limitLines = () => {
    const { max_listings: listings, max_photos_per_listing: photos, max_videos_per_listing: videos, max_service_counties: counties } = form;

    return [
        listings === null ? 'Anunțuri nelimitate' : count(listings, 'anunț activ', 'anunțuri active'),
        photos === null ? 'Fotografii nelimitate' : `${count(photos, 'fotografie', 'fotografii')} per anunț`,
        videos === null ? 'Videoclipuri nelimitate' : Number(videos) > 0 ? `${count(videos, 'videoclip', 'videoclipuri')} per anunț` : null,
        counties === null ? 'Vizibil în toată țara' : Number(counties) > 1 ? `Vizibil în ${count(counties, 'județ', 'județe')}` : null,
        form.allows_featured_placement ? 'Poziționare prioritară în căutare' : null,
    ].filter(Boolean);
};

// Replaces the lines that talk about limits and keeps the hand-written ones.
const syncFeatures = () => {
    const custom = form.features.filter((line) => line.trim() && !/anunț|fotografi|video|prioritar|județ|toată țara/i.test(line));
    form.features = [...limitLines(), ...custom].slice(0, MAX_FEATURES);
    form.clearErrors();
};

const price = computed(() => (props.plan.is_default ? 0 : Number(form.price) || 0));
const yearlyPrice = computed(() => (props.plan.is_default ? 0 : Number(form.yearly_price) || 0));
// How much of the twelve months the year saves, for the hint under the field.
const yearlySaving = computed(() => (price.value > 0 && yearlyPrice.value > 0 ? Math.round((1 - yearlyPrice.value / (price.value * 12)) * 100) : 0));
const money = (value) => `${value.toLocaleString('ro-RO')} ${props.plan.currency}`;

const impact = computed(() => {
    const limit = form.max_listings;
    if (limit === null || limit === '') return null;

    const over = props.usage.listing_counts.filter((published) => published > Number(limit));

    return over.length ? { providers: over.length, listings: over.reduce((sum, published) => sum + published - Number(limit), 0) } : null;
});

const submit = () => {
    form.features = form.features.map((line) => line.trim()).filter(Boolean);
    form.clearErrors();

    const empty = limits.filter((limit) => form[limit.key] === '');
    if (empty.length) {
        empty.forEach((limit) => form.setError(limit.key, 'Completează o valoare sau alege Nelimitat.'));

        return;
    }

    form.put(route('administration.subscription-plans.update', props.plan.id), { preserveScroll: true });
};

const leaveMessage = 'Ai modificări nesalvate. Părăsești pagina?';
const warnOnUnload = (event) => form.isDirty && event.preventDefault();
let stopGuard;

onMounted(() => {
    window.addEventListener('beforeunload', warnOnUnload);
    stopGuard = router.on('before', (event) => {
        if (event.detail.visit.method === 'get' && form.isDirty) return window.confirm(leaveMessage);
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warnOnUnload);
    stopGuard?.();
});

// The same look the plan has on the public pricing page.
const dark = computed(() => form.is_highlighted && form.is_active);

const options = computed(() => [
    { key: 'allows_featured_placement', icon: IconBolt, label: 'Poziționare prioritară', hint: 'Furnizorii apar înaintea celorlalți în ordonarea implicită din căutare.' },
    { key: 'is_highlighted', icon: IconStar, label: 'Plan recomandat', hint: 'Evidențiat pe pagina de prețuri. Doar unul poate fi recomandat.' },
    {
        key: 'is_active',
        icon: IconPower,
        label: 'Plan activ',
        locked: props.plan.is_default,
        hint: props.plan.is_default ? 'Planul gratuit rămâne mereu activ.' : 'Inactiv: nu mai poate fi ales. Abonamentele existente rămân.',
    },
]);

const stats = computed(() => [
    { label: 'Furnizori pe plan', value: props.usage.providers_count },
    ...(props.plan.is_default ? [] : [{ label: 'Valoare lunară estimată', value: money(props.usage.providers_count * props.plan.price) }]),
    { label: 'Ultima modificare', value: props.plan.updated_at ?? '—' },
]);

const card = 'rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7';
const sectionIcon = 'flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary';
const iconButton = 'rounded-lg p-1.5 text-ivt-ink-soft transition-colors hover:bg-white hover:text-primary disabled:pointer-events-none disabled:opacity-30';
const stepButton = 'flex h-9 w-9 flex-none items-center justify-center rounded-full border border-ivt-line bg-white text-ivt-ink-soft transition hover:border-primary hover:text-primary active:scale-95 disabled:pointer-events-none disabled:opacity-30';
</script>

<template>
    <Head :title="`Editează planul ${plan.name}`" />
    <Layout title="Editează planul" :breadcrumbs="['Administrare', 'Planuri', plan.name]">
        <form class="space-y-6 pb-4" novalidate @submit.prevent="submit">
            <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-6 text-ivt-on-dark sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-blue/30 blur-3xl"></div>
                <div class="relative">
                    <Link :href="route('administration.subscription-plans.index')" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ivt-on-dark-dim transition-colors hover:text-white">
                        <IconArrowLeft class="h-3.5 w-3.5" /> Toate planurile
                    </Link>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <h2 class="break-all font-display text-3xl font-semibold tracking-tight text-white sm:text-4xl">{{ form.name || 'Fără nume' }}</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full" :class="form.is_active ? 'bg-success-400' : 'bg-white/40'"></span>
                            {{ form.is_active ? 'Activ' : 'Inactiv' }}
                        </span>
                        <span v-if="form.is_highlighted && form.is_active" class="inline-flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-white">
                            <IconStar class="h-3.5 w-3.5" /> Recomandat
                        </span>
                    </div>
                    <dl class="mt-6 flex flex-wrap gap-3">
                        <div v-for="stat in stats" :key="stat.label" class="min-w-40 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur">
                            <dt class="text-xs text-ivt-on-dark-dim">{{ stat.label }}</dt>
                            <dd class="mt-1 text-lg font-semibold tabular-nums">{{ stat.value }}</dd>
                        </div>
                    </dl>
                </div>
            </header>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="space-y-6">
                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconMoney class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Detalii și preț</h3>
                        </div>

                        <div class="mt-6 rounded-2xl bg-ivt-paper-2/60 p-5">
                            <label for="plan-price" class="text-sm font-medium text-ivt-ink-soft">Preț lunar</label>
                            <div class="mt-1 flex items-baseline gap-3 border-b-2 border-ivt-line pb-1 transition-colors focus-within:border-primary">
                                <input
                                    id="plan-price"
                                    v-model="form.price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    :disabled="plan.is_default"
                                    class="w-full min-w-0 border-0 bg-transparent p-0 font-display text-4xl font-semibold tabular-nums text-ivt-ink focus:ring-0 disabled:opacity-50"
                                />
                                <span class="flex-none text-sm font-semibold text-ivt-ink-faint">{{ plan.currency }} / lună</span>
                            </div>
                            <p v-if="form.errors.price" class="mt-2 text-sm text-danger-600" role="alert">{{ form.errors.price }}</p>
                            <p class="mt-2 text-xs text-ivt-ink-faint">{{ plan.is_default ? 'Planul gratuit rămâne mereu gratuit.' : `12 luni la prețul lunar: ${money(price * 12)}` }}</p>
                        </div>

                        <div v-if="!plan.is_default" class="mt-4 rounded-2xl bg-ivt-paper-2/60 p-5">
                            <label for="plan-yearly-price" class="text-sm font-medium text-ivt-ink-soft">Preț anual <span class="font-normal text-ivt-ink-faint">(opțional)</span></label>
                            <div class="mt-1 flex items-baseline gap-3 border-b-2 border-ivt-line pb-1 transition-colors focus-within:border-primary">
                                <input
                                    id="plan-yearly-price"
                                    v-model="form.yearly_price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    placeholder="Fără plan anual"
                                    class="w-full min-w-0 border-0 bg-transparent p-0 font-display text-4xl font-semibold tabular-nums text-ivt-ink placeholder:text-ivt-ink-faint/50 focus:ring-0"
                                />
                                <span class="flex-none text-sm font-semibold text-ivt-ink-faint">{{ plan.currency }} / an</span>
                            </div>
                            <p v-if="form.errors.yearly_price" class="mt-2 text-sm text-danger-600" role="alert">{{ form.errors.yearly_price }}</p>
                            <p class="mt-2 text-xs text-ivt-ink-faint">
                                {{ yearlySaving > 0 ? `Furnizorul economisește ${yearlySaving}% față de 12 luni plătite lunar.` : 'Lasă gol dacă planul se vinde doar lunar.' }}
                            </p>
                        </div>

                        <div class="mt-5 grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem]">
                            <TextInput v-model="form.name" label="Nume" :error="form.errors.name" />
                            <TextInput v-model="form.position" type="number" min="0" label="Ordine afișare" :error="form.errors.position" />
                        </div>
                        <TextareaInput v-model="form.description" class="mt-4" rows="2" maxlength="255" label="Descriere" :error="form.errors.description" />
                        <p class="mt-1 text-right text-xs tabular-nums text-ivt-ink-faint">{{ form.description.length }} / 255</p>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconSliders class="h-5 w-5" /></span>
                            <div>
                                <h3 class="font-display text-lg text-ivt-ink">Limite</h3>
                                <p class="text-xs text-ivt-ink-faint">Se aplică imediat la salvare. Fișierele deja încărcate se păstrează.</p>
                            </div>
                        </div>

                        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <div v-for="limit in limits" :key="limit.key" class="flex flex-col rounded-2xl border p-4 transition-colors" :class="form[limit.key] === null ? 'border-primary/30 bg-primary/5' : 'border-ivt-line'">
                                <p class="flex items-center gap-2 text-sm font-medium text-ivt-ink">
                                    <component :is="limit.icon" class="h-4 w-4 flex-none text-primary" /> {{ limit.label }}
                                </p>

                                <div class="my-4 flex h-12 items-center justify-between gap-2">
                                    <template v-if="form[limit.key] !== null">
                                        <button type="button" :class="stepButton" :disabled="Number(form[limit.key]) <= 0" :aria-label="`Scade: ${limit.label}`" @click="step(limit.key, -1)"><IconMinus class="h-4 w-4" /></button>
                                        <input
                                            v-model="form[limit.key]"
                                            type="number"
                                            min="0"
                                            :aria-label="limit.label"
                                            class="w-full min-w-0 border-0 bg-transparent p-0 text-center font-display text-3xl font-semibold tabular-nums text-ivt-ink [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none"
                                        />
                                        <button type="button" :class="stepButton" :aria-label="`Crește: ${limit.label}`" @click="step(limit.key, 1)"><IconPlus class="h-4 w-4" /></button>
                                    </template>
                                    <span v-else class="w-full text-center text-5xl leading-none text-primary" aria-label="Nelimitat">∞</span>
                                </div>
                                <p v-if="form.errors[limit.key]" class="mb-2 text-xs text-danger-600" role="alert">{{ form.errors[limit.key] }}</p>

                                <button
                                    type="button"
                                    :aria-pressed="form[limit.key] === null"
                                    class="mt-auto rounded-full px-3 py-1.5 text-xs font-semibold transition-colors"
                                    :class="form[limit.key] === null ? 'bg-primary text-white hover:bg-primary-bright' : 'bg-ivt-paper-2 text-ivt-ink-soft hover:text-primary'"
                                    @click="toggleUnlimited(limit, form[limit.key] !== null)"
                                >
                                    Nelimitat
                                </button>
                            </div>
                        </div>

                        <div v-if="impact" class="mt-4 flex gap-3 rounded-2xl border border-danger-400/40 bg-danger-50/60 p-4 text-sm text-danger-700" role="status">
                            <IconWarning class="h-5 w-5 flex-none" />
                            <p>
                                Cu această limită, {{ count(impact.listings, 'anunț publicat rămâne ascuns', 'anunțuri publicate rămân ascunse') }}
                                (furnizori afectați: {{ impact.providers }}). Anunțurile nu se șterg și revin dacă mărești limita.
                            </p>
                        </div>
                    </section>

                    <section :class="card">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span :class="sectionIcon"><IconListBullets class="h-5 w-5" /></span>
                                <div>
                                    <h3 class="font-display text-lg text-ivt-ink">Beneficii afișate</h3>
                                    <p class="text-xs text-ivt-ink-faint">{{ form.features.length }} din {{ MAX_FEATURES }} · trage pentru a reordona</p>
                                </div>
                            </div>
                            <button type="button" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-4 py-2 text-sm font-semibold text-primary transition-colors hover:bg-primary/15" @click="syncFeatures">
                                <IconSparkle class="h-4 w-4" /> Actualizează din limite
                            </button>
                        </div>

                        <ul class="mt-5 space-y-2">
                            <li v-for="(feature, index) in form.features" :key="index" :draggable="armed === index" @dragstart="dragged = index" @dragover.prevent="dragOver(index)" @drop.prevent @dragend="dragEnd">
                                <div
                                    class="group flex items-center gap-1 rounded-2xl border border-transparent bg-ivt-paper-2/60 py-1 pl-1 pr-2 transition focus-within:border-primary focus-within:bg-white hover:border-ivt-line"
                                    :class="[dragged === index && 'opacity-40', form.errors[`features.${index}`] && fieldErrorClass]"
                                >
                                    <span class="cursor-grab p-2 text-ivt-ink-faint active:cursor-grabbing" aria-hidden="true" @mousedown="armed = index" @mouseup="armed = null"><IconList class="h-4 w-4" /></span>
                                    <input v-model="form.features[index]" maxlength="120" :aria-label="`Beneficiul ${index + 1}`" placeholder="Scrie un beneficiu" class="min-w-0 flex-1 border-0 bg-transparent px-1 py-2 text-sm text-ivt-ink focus:ring-0" />
                                    <div class="flex transition-opacity lg:opacity-0 lg:group-focus-within:opacity-100 lg:group-hover:opacity-100">
                                        <button type="button" :class="iconButton" :disabled="index === 0" aria-label="Mută mai sus" @click="moveFeature(index, -1)"><IconArrowUp class="h-4 w-4" /></button>
                                        <button type="button" :class="iconButton" :disabled="index === form.features.length - 1" aria-label="Mută mai jos" @click="moveFeature(index, 1)"><IconArrowDown class="h-4 w-4" /></button>
                                        <button type="button" :class="iconButton" aria-label="Șterge beneficiul" @click="removeFeature(index)"><IconTrash class="h-4 w-4" /></button>
                                    </div>
                                </div>
                                <p v-if="form.errors[`features.${index}`]" class="mt-1 text-sm text-danger-600" role="alert">{{ form.errors[`features.${index}`] }}</p>
                            </li>
                        </ul>
                        <p v-if="form.errors.features" class="mt-2 text-sm text-danger-600" role="alert">{{ form.errors.features }}</p>

                        <button type="button" class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-2xl border border-dashed border-ivt-line py-3 text-sm font-semibold text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary disabled:pointer-events-none disabled:opacity-40" :disabled="form.features.length >= MAX_FEATURES" @click="addFeature">
                            <IconPlus class="h-4 w-4" /> Adaugă beneficiu
                        </button>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconEye class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Vizibilitate</h3>
                        </div>

                        <div class="mt-6 grid gap-4 md:grid-cols-3">
                            <button
                                v-for="option in options"
                                :key="option.key"
                                type="button"
                                role="switch"
                                :aria-checked="form[option.key]"
                                :disabled="option.locked"
                                class="flex flex-col rounded-2xl border p-4 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-70"
                                :class="form[option.key] ? 'border-primary bg-primary/5' : 'border-ivt-line hover:border-primary/40'"
                                @click="form[option.key] = !form[option.key]"
                            >
                                <span class="flex w-full items-center justify-between">
                                    <component :is="option.icon" class="h-5 w-5" :class="form[option.key] ? 'text-primary' : 'text-ivt-ink-faint'" />
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full border" :class="form[option.key] ? 'border-primary bg-primary text-white' : 'border-ivt-line'">
                                        <IconCheck v-if="form[option.key]" class="h-3 w-3" stroke-width="3" />
                                    </span>
                                </span>
                                <span class="mt-3 text-sm font-semibold text-ivt-ink">{{ option.label }}</span>
                                <span class="mt-1 text-xs leading-relaxed text-ivt-ink-faint">{{ option.hint }}</span>
                            </button>
                        </div>
                    </section>
                </div>

                <aside class="space-y-6 xl:sticky xl:top-28">
                    <section>
                        <p class="mb-4 text-xs font-semibold uppercase tracking-wide text-ivt-ink-faint">Previzualizare live</p>
                        <div
                            class="relative rounded-3xl p-7 transition-colors duration-300"
                            :class="dark ? 'bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night text-ivt-on-dark shadow-glow-blue' : 'border border-ivt-line bg-white text-ivt-ink shadow-ivt-soft'"
                        >
                            <span v-if="dark" class="absolute -top-3 left-7 rounded-full bg-brand px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">Recomandat</span>
                            <h4 class="break-words font-display text-xl font-medium" :class="dark ? 'text-white' : 'text-ivt-ink'">{{ form.name || 'Fără nume' }}</h4>
                            <p class="mt-2 break-words text-[13px]" :class="dark ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft'">{{ form.description }}</p>
                            <p class="mt-5 flex flex-wrap items-baseline gap-1.5">
                                <b class="font-display text-[42px] font-bold tabular-nums tracking-tight">{{ price.toLocaleString('ro-RO') }} lei</b>
                                <span class="text-[13px]" :class="dark ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">/ lună</span>
                            </p>
                            <ul class="mt-5 space-y-3 border-t pt-5" :class="dark ? 'border-white/10' : 'border-ivt-line'">
                                <template v-for="(feature, index) in form.features" :key="index">
                                    <li v-if="feature.trim()" class="flex items-start gap-2.5 text-sm" :class="dark ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft'">
                                        <span class="mt-0.5 flex h-4 w-4 flex-none items-center justify-center rounded-full" :class="dark ? 'bg-ivt-blue-bright/20 text-ivt-blue-bright' : 'bg-primary/10 text-primary'">
                                            <IconCheck class="h-2.5 w-2.5" stroke-width="3" />
                                        </span>
                                        <span class="min-w-0 break-words">{{ feature }}</span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </section>

                    <section :class="card">
                        <h3 class="font-display text-lg text-ivt-ink">Furnizori recenți</h3>
                        <ul v-if="usage.latest.length" class="mt-3 space-y-1">
                            <li v-for="provider in usage.latest" :key="provider.id">
                                <component
                                    :is="page.props.auth.can.moderateProviders ? Link : 'div'"
                                    :href="page.props.auth.can.moderateProviders ? route('administration.providers.show', provider.id) : undefined"
                                    class="-mx-2 flex items-center gap-3 rounded-xl p-2 transition-colors hover:bg-ivt-paper-2/60"
                                >
                                    <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-bold uppercase text-primary">{{ provider.company_name.charAt(0) }}</span>
                                    <span class="truncate text-sm text-ivt-ink">{{ provider.company_name }}</span>
                                </component>
                            </li>
                        </ul>
                        <p v-else class="mt-3 text-sm text-ivt-ink-soft">Niciun furnizor pe acest plan.</p>
                        <Link :href="route('administration.subscriptions.index', { plan: plan.id })" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-bright">
                            Vezi abonamentele <IconArrowRight class="h-4 w-4" />
                        </Link>
                    </section>
                </aside>
            </div>

            <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="translate-y-4 opacity-0" leave-active-class="transition duration-150 ease-in" leave-to-class="translate-y-4 opacity-0">
                <div v-if="form.isDirty" class="sticky bottom-4 z-20 mx-auto flex max-w-xl flex-wrap items-center justify-between gap-3 rounded-full bg-ivt-ink py-2.5 pl-6 pr-2.5 text-ivt-on-dark shadow-xl shadow-ivt-ink/25">
                    <p class="flex items-center gap-2 text-sm" role="status"><span class="h-2 w-2 rounded-full bg-primary-bright"></span> Modificări nesalvate</p>
                    <div class="flex gap-2">
                        <button type="button" class="rounded-full px-4 py-2 text-sm font-medium text-ivt-on-dark-dim transition-colors hover:bg-white/10 hover:text-white" @click="form.reset(); form.clearErrors()">Resetează</button>
                        <button type="submit" :disabled="form.processing" class="rounded-full bg-primary px-5 py-2 text-sm font-semibold text-white hover:bg-primary-bright disabled:opacity-50">
                            {{ form.processing ? 'Se salvează...' : 'Salvează' }}
                        </button>
                    </div>
                </div>
            </Transition>
        </form>
    </Layout>
</template>
