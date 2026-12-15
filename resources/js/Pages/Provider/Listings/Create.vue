<script setup>
import { computed, ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import ListingFields from './Partials/ListingFields.vue';
import PhotoPicker from './Partials/PhotoPicker.vue';
import ListingPost from '@/Components/Provider/ListingPost.vue';
import { IconSparkle, IconWarning, IconCircleNotch } from '@/icons';

const props = defineProps({
    categories: Array,
    counties: Array,
    serviceArea: { type: Object, default: () => ({ max: null, plan_name: null }) },
    eventTypes: { type: Array, default: () => [] },
    quota: Object,
});

const form = useForm({
    title: '',
    category_id: '',
    new_category: '',
    description: '',
    price_type: 'on_request',
    price_from: '',
    price_to: '',
    benefits: [],
    event_types: [],
    new_event_type: '',
    county_id: null,
    locality_id: null,
    service_county_ids: [],
    serves_nationwide: false,
    shows_availability: false,
    availability_note: '',
    photos: [],
});

const coverUrl = ref(null);

const quotaReached = computed(() => props.quota.max !== null && props.quota.used >= props.quota.max);

const submit = () => form.post(route('provider.listings.store'));

const previewListing = computed(() => ({
    title: form.title,
    category: form.new_category || (props.categories.find((c) => c.id === form.category_id)?.name ?? 'Categorie'),
    category_slug: props.categories.find((c) => c.id === form.category_id)?.slug ?? null,
    price_type: form.price_type,
    price_from: form.price_from,
    price_to: form.price_to,
    county: props.counties.find((c) => c.id === form.county_id) ?? null,
    locality: null,
    status: 'draft',
    cover_url: coverUrl.value,
    photos_count: form.photos.length,
    posted_at: 'Previzualizare',
    excerpt: form.description.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220),
}));
</script>

<template>
    <ProviderLayout title="Anunț nou">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="font-display text-2xl text-ivt-ink">Creează un anunț nou</h2>
                <p class="text-sm text-ivt-ink-soft mt-1">Completează detaliile și adaugă fotografii. Poți rafina totul și după salvare.</p>
            </div>
            <div v-if="quota.max !== null" class="flex-none text-right">
                <p class="text-xs text-ivt-ink-soft">Plan {{ quota.plan_name }}</p>
                <p class="text-sm font-semibold" :class="quotaReached ? 'text-danger-600' : 'text-ivt-ink'">{{ quota.used }} / {{ quota.max }} anunțuri</p>
            </div>
        </div>

        <div v-if="quotaReached" class="flex items-start gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 mb-6">
            <IconWarning class="w-5 h-5 text-warning-500 flex-none mt-0.5" />
            <div>
                <p class="text-sm font-semibold text-warning-700">Ai atins limita planului {{ quota.plan_name }}</p>
                <p class="text-sm text-warning-700/80 mt-0.5">Arhivează un anunț existent sau treci la un plan superior pentru a mai publica anunțuri noi.</p>
            </div>
        </div>

        <div class="grid xl:grid-cols-[1fr_22rem] gap-6 items-start">
            <form @submit.prevent="submit" class="min-w-0 space-y-5">
                <ListingFields :form="form" :categories="categories" :event-types="eventTypes" :counties="counties" :service-area="serviceArea" />

                <PhotoPicker v-model="form.photos" :max="quota.max_photos" :errors="form.errors" @cover="coverUrl = $event" />

                <!-- Sticky action bar -->
                <div class="sticky bottom-[4.5rem] lg:bottom-3 z-10 flex flex-wrap items-center gap-3 rounded-2xl border border-ivt-line bg-white/90 px-5 py-3.5 shadow-[0_8px_30px_-10px_rgba(11,16,32,0.2)] backdrop-blur-xl">
                    <button
                        type="submit"
                        :disabled="form.processing || quotaReached"
                        class="inline-flex items-center gap-2 rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-primary/25 transition-all duration-200 hover:brightness-110 hover:shadow-glow-blue hover:shadow-glow-primary active:scale-[0.98] disabled:opacity-60 disabled:pointer-events-none"
                    >
                        <IconCircleNotch v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Salvează ca ciornă
                    </button>
                    <Link :href="route('provider.listings.index')" class="rounded-full px-4 py-2.5 text-sm font-medium text-ivt-ink-soft transition-colors duration-150 hover:bg-ivt-paper-2 hover:text-ivt-ink">
                        Anulează
                    </Link>
                </div>
            </form>

            <div class="xl:sticky xl:top-20 space-y-3">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-ivt-ink-soft uppercase tracking-wide px-1">
                    <IconSparkle class="w-3.5 h-3.5" /> Previzualizare live
                </p>
                <ListingPost :listing="previewListing" preview />
                <p class="text-xs text-ivt-ink-soft px-1">Așa va arăta anunțul tău în listări. Prima fotografie este cea principală.</p>
            </div>
        </div>
    </ProviderLayout>
</template>
