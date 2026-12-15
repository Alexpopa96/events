<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import DetailsSection from './Partials/Sections/DetailsSection.vue';
import PriceSection from './Partials/Sections/PriceSection.vue';
import LocationSection from './Partials/Sections/LocationSection.vue';
import AvailabilitySection from './Partials/Sections/AvailabilitySection.vue';
import MediaManager from './Partials/MediaManager.vue';
import ListingPost from '@/Components/Provider/ListingPost.vue';
import TrendChart from '@/Components/Provider/TrendChart.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { IconCalendarBlank, IconEye, IconWarning, IconImage, IconSparkle, IconPhone, IconChats, IconChartBar, IconTag, IconCurrency, IconMapPin, IconCheckCircle, IconCircleNotch, IconArrowLeft } from '@/icons';

const props = defineProps({
    listing: Object,
    categories: Array,
    counties: Array,
    serviceArea: { type: Object, default: () => ({ max: null, plan_name: null }) },
    eventTypes: { type: Array, default: () => [] },
    mediaLimits: Object,
    stats: Object,
    trend: Array,
});

const form = useForm({
    title: props.listing.title,
    category_id: props.listing.category_id,
    new_category: '',
    description: props.listing.description ?? '',
    price_type: props.listing.price_type,
    price_from: props.listing.price_from ?? '',
    price_to: props.listing.price_to ?? '',
    benefits: props.listing.benefits ?? [],
    event_types: props.listing.event_types ?? [],
    new_event_type: '',
    county_id: props.listing.county_id,
    locality_id: props.listing.locality_id,
    service_county_ids: props.listing.service_county_ids ?? [],
    serves_nationwide: props.listing.serves_nationwide ?? false,
    shows_availability: props.listing.shows_availability,
    availability_note: props.listing.availability_note ?? '',
    action: 'save',
});

const submitWithAction = (action) => {
    form.transform((data) => ({ ...data, action })).put(route('provider.listings.update', props.listing.id), {
        // A saved proposal is now a real category or event type on the listing.
        onSuccess: () => {
            form.new_category = '';
            form.category_id = props.listing.category_id;
            form.new_event_type = '';
            form.event_types = props.listing.event_types ?? [];
        },
    });
};

const confirmUnpublishOpen = ref(false);
const confirmUnpublish = () => {
    confirmUnpublishOpen.value = false;
    submitWithAction('unpublish');
};

const statusMeta = {
    draft: { label: 'Ciornă', dot: 'bg-white/40' },
    pending_review: { label: 'În verificare', dot: 'bg-warning-400' },
    published: { label: 'Publicat', dot: 'bg-success-400' },
    rejected: { label: 'Respins', dot: 'bg-danger-400' },
    archived: { label: 'Arhivat', dot: 'bg-white/40' },
};

const status = computed(() => statusMeta[props.listing.status] ?? { label: props.listing.status, dot: 'bg-white/40' });

const previewListing = computed(() => ({
    title: form.title,
    category: form.new_category || (props.categories.find((c) => c.id === form.category_id)?.name ?? 'Categorie'),
    category_slug: props.categories.find((c) => c.id === form.category_id)?.slug ?? null,
    price_type: form.price_type,
    price_from: form.price_from,
    price_to: form.price_to,
    county: props.counties.find((c) => c.id === form.county_id) ?? props.listing.county ?? null,
    locality: props.listing.locality_id === form.locality_id ? props.listing.locality : null,
    status: props.listing.status,
    cover_url: props.listing.media.find((m) => m.is_cover)?.url ?? props.listing.media[0]?.url ?? null,
    photos_count: props.listing.media.filter((m) => m.type === 'photo').length,
    posted_at: 'Previzualizare',
    excerpt: form.description.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220),
}));

const coverUrl = computed(() => previewListing.value.cover_url);

const card = 'rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft';

const statCards = computed(() => [
    { label: 'Vizualizări', value: props.stats.views, icon: IconEye },
    { label: 'Click-uri telefon', value: props.stats.phone_clicks, icon: IconPhone },
    { label: 'Click-uri WhatsApp', value: props.stats.whatsapp_clicks, icon: IconChats },
    { label: 'Rată de conversie', value: `${props.stats.conversion_rate}%`, icon: IconChartBar },
]);

const files = computed(() => props.listing.media.length);
const hasPrice = computed(() => form.price_type === 'on_request' || !!form.price_from);
const placeName = computed(() => [previewListing.value.locality?.name, previewListing.value.county?.name].filter(Boolean).join(', '));

// Tabs; each one shows what is filled in so far.
const activeTab = ref('details');
const tabs = computed(() => [
    {
        key: 'details',
        label: 'Detalii',
        icon: IconTag,
        title: 'Detalii despre serviciu',
        hint: 'Titlul, categoria și descrierea pe care le văd clienții.',
        summary: previewListing.value.category,
        hasError: !!(form.errors.title || form.errors.category_id || form.errors.new_category || form.errors.new_event_type),
    },
    {
        key: 'price',
        label: 'Preț',
        icon: IconCurrency,
        title: 'Preț și beneficii',
        hint: 'Cât costă serviciul și ce include.',
        summary: form.price_type === 'on_request' ? 'La cerere' : form.price_from ? `${Number(form.price_from).toLocaleString('ro-RO')} RON` : 'Necompletat',
        hasError: !!(form.errors.price_from || form.errors.price_to || Object.keys(form.errors).some((key) => key.startsWith('benefits'))),
    },
    {
        key: 'location',
        label: 'Locație',
        icon: IconMapPin,
        title: 'Locație',
        hint: 'Unde oferi serviciul.',
        summary: placeName.value || 'Necompletată',
        hasError: !!(form.errors.county_id || form.errors.locality_id || form.errors.serves_nationwide || Object.keys(form.errors).some((key) => key.startsWith('service_county_ids'))),
    },
    {
        key: 'availability',
        label: 'Calendar',
        icon: IconCalendarBlank,
        title: 'Disponibilitate',
        hint: 'Ce vede clientul când verifică o dată.',
        summary: form.shows_availability ? 'Afișat' : 'Ascuns',
        hasError: !!(form.errors.shows_availability || form.errors.availability_note),
    },
    {
        key: 'media',
        label: 'Media',
        icon: IconImage,
        title: 'Fotografii și videoclipuri',
        hint: 'Se salvează imediat ce le încarci.',
        summary: files.value === 1 ? '1 fișier' : `${files.value} fișiere`,
        hasError: false,
    },
]);
const currentTab = computed(() => tabs.value.find((tab) => tab.key === activeTab.value));

const checklist = computed(() => [
    { label: 'Titlu', done: !!form.title?.trim(), tab: 'details' },
    { label: 'Categorie', done: !!(form.category_id || form.new_category), tab: 'details' },
    { label: 'Descriere', done: !!previewListing.value.excerpt, tab: 'details' },
    { label: 'Preț', done: hasPrice.value, tab: 'price' },
    { label: 'Locație', done: !!form.county_id, tab: 'location' },
    { label: 'Fotografii', done: props.listing.media.some((m) => m.type === 'photo'), tab: 'media' },
]);
const progress = computed(() => Math.round((checklist.value.filter((item) => item.done).length / checklist.value.length) * 100));

watch(() => form.errors, (errors) => {
    if (!Object.keys(errors).length) return;
    const firstErrorTab = tabs.value.find((tab) => tab.hasError);
    if (firstErrorTab) activeTab.value = firstErrorTab.key;
});
</script>

<template>
    <ProviderLayout title="Editează anunț">
        <!-- Hero -->
        <header class="relative mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-5 text-ivt-on-dark sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-violet/30 blur-3xl"></div>
            <div class="relative">
                <Link :href="route('provider.listings.index')" class="group inline-flex items-center gap-1.5 text-xs font-semibold text-ivt-on-dark-dim transition-colors hover:text-white">
                    <IconArrowLeft class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" /> Toate anunțurile
                </Link>

                <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-5">
                    <div class="h-24 w-32 flex-none overflow-hidden rounded-2xl bg-white/10 ring-1 ring-white/15">
                        <img v-if="coverUrl" :src="coverUrl" alt="" class="h-full w-full object-cover" />
                        <div v-else class="flex h-full w-full items-center justify-center"><IconImage class="h-8 w-8 text-ivt-on-dark-dim" /></div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full" :class="status.dot"></span> {{ status.label }}
                        </span>
                        <h2 class="mt-2 break-words font-display text-2xl font-semibold tracking-tight text-white sm:text-3xl">{{ form.title || 'Anunț fără titlu' }}</h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ivt-on-dark-dim">
                            <span class="flex items-center gap-1"><IconEye class="h-3.5 w-3.5" /> {{ listing.views_count }} vizualizări</span>
                            <span class="flex items-center gap-1"><IconCalendarBlank class="h-3.5 w-3.5" /> creat pe {{ listing.created_at }}</span>
                            <span v-if="listing.published_at" class="flex items-center gap-1"><IconSparkle class="h-3.5 w-3.5" /> publicat pe {{ listing.published_at }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div v-if="listing.status === 'published' && listing.hidden_by_plan" class="flex items-start gap-3 rounded-2xl border border-warning-100 bg-warning-50 px-5 py-4 mb-5">
            <IconWarning class="w-5 h-5 text-warning-600 flex-none mt-0.5" />
            <div>
                <p class="text-sm font-semibold text-warning-700">Anunțul nu este vizibil pe site</p>
                <p class="text-sm text-warning-700 mt-0.5">
                    Planul tău nu îl acoperă. Reapare dacă treci la un
                    <Link :href="route('provider.subscription.index')" class="font-semibold underline">plan superior</Link>
                    sau dacă îl activezi în locul altuia.
                </p>
                <Link
                    :href="route('provider.listings.activate', listing.id)"
                    method="post"
                    as="button"
                    preserve-scroll
                    class="mt-3 rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-primary-bright"
                >
                    Activează acest anunț
                </Link>
            </div>
        </div>

        <div v-if="listing.status === 'rejected' && listing.rejection_reason" class="flex items-start gap-3 rounded-2xl border border-danger-200 bg-danger-50 px-5 py-4 mb-5">
            <IconWarning class="w-5 h-5 text-danger-500 flex-none mt-0.5" />
            <div>
                <p class="text-sm font-semibold text-danger-700">Anunțul a fost respins</p>
                <p class="text-sm text-danger-600 mt-0.5">{{ listing.rejection_reason }}</p>
            </div>
        </div>

        <div class="grid xl:grid-cols-[1fr_22rem] gap-5 items-start">
            <div class="space-y-5 min-w-0">
                <!-- Section switcher -->
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5" role="tablist">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.key"
                        class="relative min-w-0 rounded-2xl border bg-white p-4 text-left transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20"
                        :class="activeTab === tab.key ? 'border-primary ring-4 ring-primary/10' : 'border-ivt-line hover:border-primary/30'"
                        @click="activeTab = tab.key"
                    >
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl transition-colors" :class="activeTab === tab.key ? 'bg-primary text-white' : 'bg-ivt-paper-2 text-primary'">
                            <component :is="tab.icon" class="h-5 w-5" />
                        </span>
                        <span class="mt-3 block text-sm font-semibold text-ivt-ink">{{ tab.label }}</span>
                        <span class="block truncate text-xs text-ivt-ink-faint">{{ tab.summary }}</span>
                        <span v-if="tab.hasError" class="absolute right-3 top-3 h-2.5 w-2.5 rounded-full bg-danger-500" aria-label="Are erori"></span>
                    </button>
                </div>

                <div :class="card">
                    <div class="border-b border-ivt-line px-5 py-4 sm:px-7">
                        <h3 class="font-display text-lg text-ivt-ink">{{ currentTab.title }}</h3>
                        <p class="text-xs text-ivt-ink-faint">{{ currentTab.hint }}</p>
                    </div>

                    <form @submit.prevent="submitWithAction('save')">
                        <div class="p-5 sm:p-7">
                            <div v-show="activeTab === 'details'">
                                <DetailsSection :form="form" :categories="categories" :event-types="eventTypes" :heading="false" />
                            </div>
                            <div v-show="activeTab === 'price'">
                                <PriceSection :form="form" :heading="false" />
                            </div>
                            <div v-show="activeTab === 'location'">
                                <LocationSection :form="form" :counties="counties" :service-area="serviceArea" :heading="false" />
                            </div>
                            <div v-show="activeTab === 'availability'">
                                <AvailabilitySection :form="form" />
                            </div>
                            <div v-show="activeTab === 'media'">
                                <MediaManager :listing-id="listing.id" :media="listing.media" :limits="mediaLimits" />
                            </div>
                        </div>

                        <!-- Sticky action bar -->
                        <div class="sticky bottom-[4.5rem] lg:bottom-0 z-10 flex flex-wrap items-center gap-3 rounded-b-3xl border-t border-ivt-line bg-white/90 px-5 py-4 sm:px-7 backdrop-blur-xl">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white px-5 py-2.5 text-sm font-semibold text-ivt-ink shadow-sm shadow-ivt-ink/5 transition-all duration-200 hover:bg-ivt-paper-2 disabled:opacity-60 disabled:pointer-events-none"
                            >
                                <IconCircleNotch v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Salvează modificările
                            </button>

                            <button
                                v-if="['draft', 'rejected'].includes(listing.status)"
                                type="button"
                                :disabled="form.processing"
                                @click="submitWithAction('submit')"
                                class="inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-primary/25 transition-all duration-200 hover:brightness-110 hover:shadow-glow-blue hover:shadow-glow-primary active:scale-[0.98] disabled:opacity-60 disabled:pointer-events-none"
                            >
                                Trimite spre verificare
                            </button>

                            <button
                                v-if="['published', 'pending_review'].includes(listing.status)"
                                type="button"
                                :disabled="form.processing"
                                @click="confirmUnpublishOpen = true"
                                class="rounded-full px-4 py-2.5 text-sm font-semibold text-ivt-ink-soft transition-colors duration-150 hover:bg-ivt-paper-2 hover:text-ivt-ink"
                            >
                                Retrage la ciornă
                            </button>

                            <span v-if="form.recentlySuccessful" class="inline-flex items-center gap-1.5 text-sm text-success-600">
                                <IconCheckCircle class="h-4 w-4" /> Salvat.
                            </span>
                        </div>
                    </form>
                </div>

                <!-- Performance -->
                <div :class="card" class="p-5 sm:p-7">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconChartBar class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-display text-lg text-ivt-ink">Performanță</h3>
                            <p class="text-xs text-ivt-ink-faint">Cardurile arată totalul de la publicare, iar graficul perioada aleasă.</p>
                        </div>
                    </div>

                    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div v-for="stat in statCards" :key="stat.label" class="rounded-2xl border border-ivt-line p-4">
                            <p class="flex items-center gap-1.5 text-xs text-ivt-ink-soft">
                                <component :is="stat.icon" class="h-3.5 w-3.5 flex-none text-primary" /> {{ stat.label }}
                            </p>
                            <p class="mt-2 font-display text-2xl font-semibold tabular-nums text-ivt-ink">{{ stat.value }}</p>
                        </div>
                    </div>

                    <TrendChart :data="trend" />
                </div>
            </div>

            <div class="space-y-5 xl:sticky xl:top-20">
                <div :class="card" class="p-5">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="font-display text-lg text-ivt-ink">Completare anunț</p>
                        <p class="text-lg font-bold tabular-nums text-ivt-ink">{{ progress }}%</p>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-ivt-paper-2">
                        <div class="h-full rounded-full transition-all duration-500" :class="progress === 100 ? 'bg-success-500' : 'bg-primary'" :style="{ width: progress + '%' }"></div>
                    </div>
                    <ul class="mt-4 space-y-1">
                        <li v-for="item in checklist" :key="item.label">
                            <button type="button" class="flex w-full items-center gap-2.5 rounded-xl px-2 py-1.5 text-left text-sm transition-colors hover:bg-ivt-paper-2/60" @click="activeTab = item.tab">
                                <IconCheckCircle v-if="item.done" class="h-4 w-4 flex-none text-success-600" />
                                <span v-else class="h-4 w-4 flex-none rounded-full border-2 border-dashed border-ivt-line"></span>
                                <span :class="item.done ? 'text-ivt-ink-soft' : 'font-semibold text-ivt-ink'">{{ item.label }}</span>
                                <span v-if="!item.done" class="ml-auto text-xs font-semibold text-primary">Adaugă</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <p class="flex items-center gap-1.5 text-xs font-semibold text-ivt-ink-soft uppercase tracking-wide px-1">
                    <IconSparkle class="w-3.5 h-3.5" /> Previzualizare live
                </p>
                <ListingPost :listing="previewListing" preview />
            </div>
        </div>

        <ConfirmDialog
            v-model:show="confirmUnpublishOpen"
            title="Retragi anunțul la ciornă?"
            message="Anunțul nu va mai fi vizibil publicului până când îl trimiți din nou spre verificare."
            confirm-label="Retrage"
            variant="default"
            :processing="form.processing"
            @confirm="confirmUnpublish"
        />
    </ProviderLayout>
</template>
