<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import { IconCaretLeft, IconCheck, IconMinus, IconScale, IconShieldCheck, IconX } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';
import { depositLabel } from '@/Composables/useDeposit';
import { useCompare } from '@/Composables/useCompare';

const props = defineProps({
    listings: { type: Array, default: () => [] },
    max: { type: Number, default: 4 },
});

const compare = useCompare();

// A shared link brings its own listings: the bar and the page then agree.
onMounted(() => {
    compare.items.value = props.listings.map((item) => ({ slug: item.slug, title: item.title, cover_url: item.cover_url }));
    localStorage.setItem('compare.listings', JSON.stringify(compare.items.value));
});

const withPrice = computed(() => props.listings.filter((item) => item.price_type !== 'on_request' && item.price_from));
const lowestPrice = computed(() => (withPrice.value.length > 1 ? Math.min(...withPrice.value.map((item) => Number(item.price_from))) : null));
const bestRating = computed(() => {
    const ratings = props.listings.map((item) => Number(item.rating) || 0);
    return ratings.filter(Boolean).length > 1 ? Math.max(...ratings) : null;
});
const mostReviews = computed(() => {
    const counts = props.listings.map((item) => item.reviews_count || 0);
    return counts.filter(Boolean).length > 1 ? Math.max(...counts) : null;
});

const location = (item) => [item.locality, item.county].filter(Boolean).join(', ') || '—';

// Every highlight the listings promise, so a gap shows up as a dash.
const benefits = computed(() => [...new Set(props.listings.flatMap((item) => item.benefits))]);

const rows = computed(() => [
    { label: 'Preț', value: (item) => formatListingPrice(item), best: (item) => lowestPrice.value !== null && Number(item.price_from) === lowestPrice.value && item.price_type !== 'on_request' },
    { label: 'Avans', value: (item) => depositLabel(item) || '—' },
    { label: 'Rating', value: (item) => (item.rating ? `★ ${item.rating}` : '—'), best: (item) => bestRating.value !== null && Number(item.rating) === bestRating.value },
    { label: 'Recenzii', value: (item) => item.reviews_count || '—', best: (item) => mostReviews.value !== null && item.reviews_count === mostReviews.value },
    { label: 'Locație', value: location },
    { label: 'Acoperire', value: (item) => (item.serves_nationwide ? 'Toată țara' : 'Local') },
    { label: 'Tipuri de evenimente', value: (item) => (item.event_types.length ? item.event_types.join(', ') : '—') },
]);

const onlyDiff = ref(false);
const isDifferent = (row) => new Set(props.listings.map((item) => String(row.value(item)))).size > 1;
const visibleRows = computed(() => (onlyDiff.value ? rows.value.filter(isDifferent) : rows.value));
const visibleBenefits = computed(() => (onlyDiff.value ? benefits.value.filter((b) => props.listings.some((i) => i.benefits.includes(b)) && props.listings.some((i) => !i.benefits.includes(b))) : benefits.value));
const isCheapest = (item) => lowestPrice.value !== null && item.price_type !== 'on_request' && Number(item.price_from) === lowestPrice.value;
const isTopRated = (item) => bestRating.value !== null && Number(item.rating) === bestRating.value;

const remove = (slug) => {
    compare.remove(slug);
    router.get(route('listings.compare', { anunturi: props.listings.filter((item) => item.slug !== slug).map((item) => item.slug) }), {}, { preserveScroll: true, replace: true });
};
const clearAll = () => {
    compare.clear();
    router.get(route('listings.compare'), {}, { replace: true });
};
</script>

<template>
    <ClientLayout title="Compară anunțuri" full-bleed>
        <Head><meta name="robots" content="noindex" /></Head>

        <div class="mx-auto max-w-[1600px] px-4 pb-10 pt-4 sm:px-6 lg:px-8 lg:pt-8">
            <div class="flex items-center gap-3 lg:gap-4">
                <Link :href="route('listings.index')" class="hidden h-11 w-11 flex-none items-center justify-center rounded-full bg-white ring-1 ring-primary/20 transition-colors hover:text-primary lg:flex" aria-label="Înapoi la anunțuri"><IconCaretLeft class="h-4 w-4" /></Link>
                <div class="min-w-0 flex-1">
                    <h1 class="font-display text-[26px] font-extrabold leading-tight tracking-tight lg:text-[30px]">Compară anunțuri</h1>
                    <p class="text-[14px] text-ivt-ink-soft">{{ listings.length }} din maximum {{ max }} alese</p>
                </div>
                <button v-if="listings.length" type="button" class="flex-none rounded-full bg-white px-4 py-2 text-[13px] font-semibold text-ivt-ink-soft ring-1 ring-primary/20 transition-colors hover:text-primary" @click="clearAll">Golește</button>
            </div>

            <div v-if="listings.length < 2" class="mt-6 rounded-[28px] bg-gradient-to-br from-primary/[0.1] via-primary/[0.04] to-white px-6 py-12 text-center ring-1 ring-primary/25">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-gradient-to-br from-primary to-primary-bright text-white"><IconScale class="h-8 w-8" /></span>
                <p class="mt-4 font-display text-[20px] font-bold">{{ listings.length ? 'Mai alege cel puțin un anunț' : 'Nu ai ales încă niciun anunț' }}</p>
                <p class="mx-auto mt-1.5 max-w-sm text-[13.5px] text-ivt-ink-soft">Apasă pe butonul „Compară” de pe cardurile anunțurilor, ca să le pui unul lângă altul.</p>
                <Link :href="route('listings.index')" class="btn-brand pressable mt-5 inline-flex px-6 py-3.5 text-sm font-bold">Răsfoiește anunțurile</Link>
            </div>

            <template v-else>
                <label class="mt-4 inline-flex cursor-pointer select-none items-center gap-2.5 rounded-full bg-white py-1.5 pl-1.5 pr-4 text-[13px] font-semibold ring-1 ring-primary/20">
                    <input v-model="onlyDiff" type="checkbox" class="peer sr-only" />
                    <span class="relative h-6 w-10 rounded-full bg-ivt-paper-3 transition-colors after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-primary peer-checked:after:translate-x-4" />
                    Doar diferențele
                </label>

                <div class="mt-4 overflow-x-auto rounded-[28px] bg-white ring-1 ring-primary/15 [scrollbar-width:thin]">
                    <table class="w-full min-w-[28rem] border-separate border-spacing-0 text-[13.5px]">
                        <thead>
                            <tr>
                                <th v-for="item in listings" :key="item.slug" scope="col" class="min-w-[10.5rem] p-3 align-top font-normal">
                                    <div class="relative">
                                        <Link :href="route('listings.show', item.slug)" class="block overflow-hidden rounded-2xl bg-ivt-paper-3">
                                            <img v-if="item.cover_url" :src="item.cover_url" :alt="item.title" class="aspect-[4/3] w-full object-cover" />
                                            <span v-else class="flex aspect-[4/3] items-center justify-center"><component :is="categoryIcon(item.category_slug)" class="h-9 w-9 text-primary/40" /></span>
                                        </Link>
                                        <div class="pointer-events-none absolute inset-x-2 bottom-2 flex flex-wrap gap-1">
                                            <span v-if="isCheapest(item)" class="rounded-full bg-primary px-2 py-0.5 text-[10.5px] font-bold text-white">Cel mai ieftin</span>
                                            <span v-if="isTopRated(item)" class="rounded-full bg-white px-2 py-0.5 text-[10.5px] font-bold text-primary">★ Cel mai bun rating</span>
                                        </div>
                                        <button type="button" class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-full bg-white/95 text-ivt-ink" :aria-label="`Scoate ${item.title}`" @click="remove(item.slug)">
                                            <IconX class="h-3.5 w-3.5" stroke-width="2.5" />
                                        </button>
                                    </div>
                                    <p class="mt-2.5 text-[10.5px] font-bold uppercase tracking-[0.1em] text-primary">{{ item.category }}</p>
                                    <Link :href="route('listings.show', item.slug)" class="mt-0.5 line-clamp-2 text-left text-[14.5px] font-bold leading-snug text-ivt-ink hover:text-primary">{{ item.title }}</Link>
                                    <p class="mt-1 flex items-center gap-1 truncate text-[12px] text-ivt-ink-soft">
                                        {{ item.provider.company_name }}
                                        <IconShieldCheck v-if="item.verified" class="h-3.5 w-3.5 flex-none text-primary" title="Firmă verificată" />
                                    </p>
                                    <p class="mt-2 inline-block rounded-xl bg-gradient-to-br from-primary/[0.14] to-primary/[0.04] px-3 py-1.5 font-display text-[17px] font-extrabold text-primary ring-1 ring-primary/15">{{ formatListingPrice(item) }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td :colspan="listings.length" class="border-t border-ivt-line bg-primary/[0.04] px-3 py-2 text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                                    <span class="inline-flex items-center gap-2"><span class="h-3.5 w-1 rounded-full bg-primary" />Detalii</span>
                                </td>
                            </tr>
                            <template v-for="row in visibleRows" :key="row.label">
                            <tr>
                                <th :colspan="listings.length" scope="colgroup" class="border-t border-ivt-line px-3 pb-0 pt-2.5 text-left text-[11.5px] font-medium text-ivt-ink-faint">{{ row.label }}</th>
                            </tr>
                            <tr>
                                <td v-for="item in listings" :key="item.slug" class="px-3 pb-2.5 pt-1 align-top font-semibold text-ivt-ink">
                                    <span v-if="row.best?.(item)" class="inline-flex items-center gap-1 rounded-full bg-primary px-2.5 py-0.5 text-white"><IconCheck class="h-3.5 w-3.5" stroke-width="3" />{{ row.value(item) }}</span>
                                    <template v-else>{{ row.value(item) }}</template>
                                </td>
                            </tr>
                            </template>
                            <tr v-if="!visibleRows.length">
                                <td :colspan="listings.length" class="border-t border-ivt-line p-4 text-center text-[13px] text-ivt-ink-soft">Nu există diferențe la detalii.</td>
                            </tr>

                            <template v-if="visibleBenefits.length">
                                <tr>
                                    <td :colspan="listings.length" class="border-t border-ivt-line bg-primary/[0.04] px-3 py-2 text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                                        <span class="inline-flex items-center gap-2"><span class="h-3.5 w-1 rounded-full bg-primary" />Ce include</span>
                                    </td>
                                </tr>
                                <template v-for="benefit in visibleBenefits" :key="benefit">
                                <tr>
                                    <th :colspan="listings.length" scope="colgroup" class="border-t border-ivt-line px-3 pb-0 pt-2.5 text-left text-[11.5px] font-medium text-ivt-ink-soft">{{ benefit }}</th>
                                </tr>
                                <tr>
                                    <td v-for="item in listings" :key="item.slug" class="px-3 pb-2.5 pt-1">
                                        <span v-if="item.benefits.includes(benefit)" class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/10 text-primary" aria-label="Inclus"><IconCheck class="h-4 w-4" stroke-width="3" /></span>
                                        <IconMinus v-else class="h-5 w-5 text-ivt-ink-faint/50" aria-label="Neinclus" />
                                    </td>
                                </tr>
                                </template>
                            </template>

                            <tr>
                                <td v-for="item in listings" :key="item.slug" class="border-t border-ivt-line p-3">
                                    <Link :href="route('listings.show', item.slug)" class="btn-brand pressable w-full px-4 py-2.5 text-[13px] font-bold">Vezi anunțul</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </ClientLayout>
</template>
