<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';
import debounce from 'lodash/debounce';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { IconArrowRight, IconArrowUpRight, IconArrowsClockwise, IconMagnifyingGlass, IconMapPin, IconMinus, IconPlus, IconSquaresFour, IconX } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import AppSearch from '@/Components/App/AppSearch.vue';
import DateField from '@/Components/DateField.vue';
import CountyCompare from '@/Components/Map/CountyCompare.vue';
import CountyPreview from '@/Components/Map/CountyPreview.vue';
import SearchModalField from '@/Components/Home/SearchModalField.vue';
import romania from '@/data/romania-counties.json';
import { ivt, primary } from '@/palette';
import { categoryIcon } from '@/Composables/useCategoryIcon';

const props = defineProps({
    // The same map serves listings and providers; only the words, routes and filters differ.
    kind: { type: String, default: 'listings' },
    counties: { type: Array, default: () => [] },
    total: { type: Number, default: 0 },
    filters: { type: Object, default: () => ({ category: null, event_type: null, available_on: null, q: '' }) },
    alertCountyIds: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    eventTypes: { type: Array, default: () => [] },
});

const isProviders = props.kind === 'providers';
const T = isProviders
    ? { one: 'furnizor', many: 'furnizori', cap: 'Furnizori', page: 'Harta furnizorilor', mapRoute: 'providers.map', countyRoute: 'providers.map.county', listRoute: 'providers.index', listLabel: 'Furnizori' }
    : { one: 'anunț', many: 'anunțuri', cap: 'Anunțuri', page: 'Harta anunțurilor', mapRoute: 'listings.map', countyRoute: 'listings.map.county', listRoute: 'listings.index', listLabel: 'Anunțuri' };

const hovered = ref(null);
const tooltip = ref({ x: 0, y: 0 });
const loading = ref(false);

// Bucharest sits inside Ilfov's outline, so it has to be painted last or it is hidden.
const PAINT_LAST = 'Bucuresti';
// Ilfov's centroid falls on top of Bucharest; nudge its label out of the way.
const LABEL_OFFSET_Y = { Ilfov: -26 };

// GeoJSON names are ASCII (e.g. "Bistrita-Nasaud"), same as the counties table.
const shapes = computed(() =>
    props.counties
        .filter((county) => romania.counties[county.name])
        .map((county) => ({ ...county, ...romania.counties[county.name] }))
        .sort((a, b) => (a.name === PAINT_LAST) - (b.name === PAINT_LAST))
);

const labelled = computed(() => shapes.value.filter((county) => valueOf(county) !== null));

// Picking a county (click or tap) opens a preview of its listings next to the map.
const picked = ref(null);
const pickedCounty = computed(() => picked.value && shapes.value.find((county) => county.id === picked.value));
const hoveredShape = computed(() => hovered.value && hovered.value.id !== picked.value
    ? shapes.value.find((county) => county.id === hovered.value.id)
    : null);

const preview = ref(null);
const previewLoading = ref(false);
const previews = new Map();
let previewRequest = 0;

// One answer per county and set of filters, kept so going back to a county is instant.
const fetchPreview = async (id) => {
    const params = {
        category: props.filters.category || undefined,
        event_type: props.filters.event_type || undefined,
        available_on: props.filters.available_on || undefined,
        q: props.filters.q || undefined,
    };
    const key = `${id}|${params.category ?? ''}|${params.event_type ?? ''}|${params.available_on ?? ''}|${params.q ?? ''}`;

    if (!previews.has(key)) {
        try {
            const { data } = await axios.get(route(T.countyRoute, id), { params });
            previews.set(key, data);
        } catch {
            return { total: 0, categories: [], listings: [] };
        }
    }

    return previews.get(key);
};

const loadPreview = async () => {
    if (!picked.value) return;

    const request = ++previewRequest;
    previewLoading.value = true;
    const data = await fetchPreview(picked.value);
    if (request !== previewRequest) return;
    preview.value = data;
    previewLoading.value = false;
};

/* ---------- comparing two counties ---------- */
const comparing = ref(false);
const second = ref(null);
const secondCounty = computed(() => second.value && shapes.value.find((county) => county.id === second.value));
const comparison = ref([null, null]);
let compareRequest = 0;

const loadComparison = async () => {
    if (!comparing.value || !second.value) return;

    const request = ++compareRequest;
    const [a, b] = await Promise.all([fetchPreview(picked.value), fetchPreview(second.value)]);
    if (request === compareRequest) comparison.value = [a, b];
};

const startCompare = () => {
    comparing.value = true;
    second.value = null;
    comparison.value = [null, null];
};

const stopCompare = () => {
    comparing.value = false;
    second.value = null;
    comparison.value = [null, null];
    compareRequest++;
    if (picked.value) zoomToCounties([picked.value]);
};

const swapCounties = () => {
    [picked.value, second.value] = [second.value, picked.value];
    comparison.value = [comparison.value[1], comparison.value[0]];
    loadPreview();
};

/* ---------- email alert for the picked county ---------- */
const page = usePage();
const canAlert = computed(() => Boolean(page.props.auth?.can?.saveSearch));
const isGuest = computed(() => !page.props.auth?.user);
const hasAlert = computed(() => picked.value !== null && props.alertCountyIds.includes(picked.value));
const alerting = ref(false);

const createAlert = () => {
    const county = pickedCounty.value;
    if (!county || alerting.value) return;

    const category = props.categories.find((item) => item.slug === props.filters.category);
    router.post(route('saved-searches.store'), {
        name: `Anunțuri în ${county.name}${category ? ` · ${category.name}` : ''}`,
        county_ids: [county.id],
        categories: props.filters.category ? [props.filters.category] : undefined,
        event_types: props.filters.event_type ? [props.filters.event_type] : undefined,
    }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (alerting.value = true),
        onFinish: () => (alerting.value = false),
    });
};

const closePreview = () => {
    resetZoom();
    comparing.value = false;
    second.value = null;
    comparison.value = [null, null];
    compareRequest++;
    picked.value = null;
    preview.value = null;
    previewRequest++;
};

watch(() => [props.filters.category, props.filters.event_type, props.filters.available_on, props.filters.q], () => {
    loadPreview();
    loadComparison();
});

/* ---------- what the colours mean ---------- */
const MODES = [
    { key: 'count', label: T.cap, legend: ['Mai puține', 'Mai multe'], ranking: 'Top județe', unit: T.cap },
    { key: 'price', label: 'Preț mediu', legend: ['Mai ieftin', 'Mai scump'], ranking: 'Cele mai accesibile', unit: 'Preț mediu' },
    { key: 'rating', label: 'Rating', legend: ['Rating mai mic', 'Rating mai mare'], ranking: 'Cele mai bine cotate', unit: 'Rating' },
];
const mode = ref('count');
const modeInfo = computed(() => MODES.find((item) => item.key === mode.value));

// null = nothing to show for this county in this mode.
const valueOf = (county) => {
    if (mode.value === 'count') return county.count > 0 ? county.count : null;
    return (mode.value === 'price' ? county.avg_price : county.avg_rating) ?? null;
};

const values = computed(() => props.counties.map(valueOf).filter((value) => value !== null));
const max = computed(() => Math.max(1, ...values.value));
const min = computed(() => Math.min(...values.value));

// 0..1 position of a county between the lowest and highest value.
const intensity = (county) => {
    const value = valueOf(county);
    if (value === null) return 0;
    if (mode.value === 'count') return value / max.value;
    return max.value === min.value ? 1 : (value - min.value) / (max.value - min.value);
};

const lei = (value) => `${value.toLocaleString('ro-RO')} RON`;
const formatValue = (county) => {
    const value = valueOf(county);
    if (value === null) return '–';
    if (mode.value === 'price') return lei(value);
    if (mode.value === 'rating') return value.toFixed(1);
    return String(value);
};
// Short form for the numbers drawn on the map itself.
const shortValue = (county) => {
    const value = valueOf(county);
    if (mode.value === 'price') return value >= 1000 ? `${(value / 1000).toFixed(1).replace('.0', '')}k` : String(value);
    return mode.value === 'rating' ? value.toFixed(1) : String(value);
};

// Wine (`primary`) at increasing opacity; counties without data stay neutral.
const fillFor = (county) => {
    if (valueOf(county) === null) return null;
    return { fill: primary.DEFAULT, fillOpacity: 0.18 + 0.82 * intensity(county) };
};

const ranking = computed(() =>
    props.counties
        .filter((county) => valueOf(county) !== null)
        .sort((a, b) => (mode.value === 'price' ? valueOf(a) - valueOf(b) : valueOf(b) - valueOf(a)))
        .slice(0, 10)
);

const countiesWithListings = computed(() => props.counties.filter((county) => county.count > 0).length);

const label = (count) => (count === 1 ? `1 ${T.one}` : `${count} ${T.many}`);

const share = (count) => (props.total ? Math.round((count / props.total) * 100) : 0);

const availableOn = ref(props.filters.available_on ?? '');

// Providers can be searched by name; the map and its counts follow what is typed.
const search = ref(props.filters.q ?? '');
watch(() => props.filters.q, (value) => (search.value = value ?? ''));
watch(search, debounce((value) => {
    if (value === (props.filters.q ?? '')) return;
    visit({ category: props.filters.category || undefined, q: value || undefined });
}, 350));
watch(() => props.filters.available_on, (value) => (availableOn.value = value ?? ''));
const formatDate = (value) => new Date(value).toLocaleDateString('ro-RO', { day: 'numeric', month: 'long' });

const visit = (params) => {
    router.get(route(T.mapRoute), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['counties', 'total', 'filters', 'alertCountyIds'],
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};

const setFilter = (key, value) => visit({
    category: props.filters.category || undefined,
    event_type: props.filters.event_type || undefined,
    available_on: props.filters.available_on || undefined,
    q: props.filters.q || undefined,
    [key]: value || undefined,
});

const toggle = (key, value) => setFilter(key, props.filters[key] === value ? null : value);

const clearFilters = () => visit({});

const hasFilters = computed(() => Boolean(props.filters.category || props.filters.event_type || props.filters.available_on || props.filters.q));

const activeFilters = computed(() => [
    props.filters.q && { key: 'q', label: `„${props.filters.q}”` },
    props.filters.available_on && { key: 'available_on', label: `Liber pe ${formatDate(props.filters.available_on)}` },
    props.filters.event_type && {
        key: 'event_type',
        label: props.eventTypes.find((type) => type.value === props.filters.event_type)?.label,
    },
    props.filters.category && {
        key: 'category',
        label: props.categories.find((category) => category.slug === props.filters.category)?.name,
    },
].filter((filter) => filter && filter.label));

const chipRows = computed(() => [
    !isProviders && { key: 'event_type', all: 'Orice eveniment', options: props.eventTypes },
    { key: 'category', all: 'Toate serviciile', options: props.categories.map((category) => ({ value: category.slug, label: category.name })) },
].filter(Boolean));
const chipClass = (active) => [
    'pressable inline-flex flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-4 py-2 text-[13px] font-semibold transition-colors',
    active ? 'bg-ivt-ink text-white' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line',
];

const bandItemClass = (active) => [
    'flex items-center gap-2.5 whitespace-nowrap px-6 font-display text-[17px] font-semibold transition-colors',
    active
        ? 'text-white underline decoration-ivt-accent-light decoration-2 underline-offset-[6px]'
        : 'text-white/70 hover:text-white',
];

const listingsUrl = (county) => {
    if (isProviders) {
        const category = props.categories.find((item) => item.slug === props.filters.category);
        return route('providers.index', { county_ids: [county.id], category_ids: category ? [category.id] : undefined, q: props.filters.q || undefined });
    }

    return route('listings.index', {
        county_ids: [county.id],
        category: props.filters.category || undefined,
        event_type: props.filters.event_type || undefined,
        available_on: props.filters.available_on || undefined,
    });
};

// Hero quick-jump: counties with listings first, busiest on top, empty ones alphabetical after.
const selectedCounty = ref('');

const countyOptions = computed(() =>
    [...props.counties]
        .sort((a, b) => b.count - a.count || a.name.localeCompare(b.name, 'ro'))
        .map((county) => ({ value: county.id, label: county.name, meta: county.count ? label(county.count) : `Fără ${T.many} încă` }))
);

const goToCounty = () => {
    const county = props.counties.find((item) => item.id === selectedCounty.value);
    if (county) router.get(listingsUrl(county));
};

/* ---------- zoom & pan ----------
   The map is one SVG; zooming moves its viewBox, so the picture stays sharp and
   the box keeps its shape. */
const W = romania.width;
const H = romania.height;
const MAX_ZOOM = 8;

const svgEl = ref(null);
const view = ref({ x: 0, y: 0, w: W, h: H });
const zoom = computed(() => W / view.value.w);
// Text grows more slowly than the map, so it stays readable at every zoom.
const zoomRoot = computed(() => Math.sqrt(zoom.value));

/* ---------- pins: towns of the picked county, placed by their GPS coordinates ---------- */
// The map is a plain (equirectangular) picture of Romania, so latitude/longitude map linearly onto it.
const GEO = { lon0: 20.26, lon1: 29.69, lat0: 43.62, lat1: 48.27 };
const project = (lat, lon) => ({
    x: ((lon - GEO.lon0) / (GEO.lon1 - GEO.lon0)) * romania.width,
    y: ((GEO.lat1 - lat) / (GEO.lat1 - GEO.lat0)) * romania.height,
});
const pins = computed(() => {
    if (!picked.value || comparing.value || !preview.value?.pins) return [];
    const max = Math.max(...preview.value.pins.map((pin) => pin.count), 1);

    return preview.value.pins.map((pin) => ({ ...pin, ...project(pin.lat, pin.lon), weight: pin.count / max }));
});
const pinHref = (pin) => route(T.listRoute, { county_ids: [picked.value], q: pin.name });
const openPin = (pin) => router.get(pinHref(pin));
const viewBox = computed(() => `${view.value.x} ${view.value.y} ${view.value.w} ${view.value.h}`);

const clampView = ({ x, y, w }) => {
    const width = Math.min(W, Math.max(W / MAX_ZOOM, w));
    const height = width * (H / W);
    return { x: Math.min(W - width, Math.max(0, x)), y: Math.min(H - height, Math.max(0, y)), w: width, h: height };
};

let frame = null;
const animateTo = (target) => {
    cancelAnimationFrame(frame);
    const to = clampView(target);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        view.value = to;
        return;
    }
    const from = { ...view.value };
    const start = performance.now();
    const step = (now) => {
        const t = Math.min(1, (now - start) / 280);
        const e = 1 - (1 - t) ** 3;
        view.value = { x: from.x + (to.x - from.x) * e, y: from.y + (to.y - from.y) * e, w: from.w + (to.w - from.w) * e, h: from.h + (to.h - from.h) * e };
        if (t < 1) frame = requestAnimationFrame(step);
    };
    frame = requestAnimationFrame(step);
};

// Screen position -> map coordinates under the current view.
const toMap = (clientX, clientY) => {
    const box = svgEl.value.getBoundingClientRect();
    return {
        x: view.value.x + ((clientX - box.left) / box.width) * view.value.w,
        y: view.value.y + ((clientY - box.top) / box.height) * view.value.h,
    };
};

// Keeps the point (px, py) where it is on screen while the scale changes.
const viewAround = (factor, px, py) => {
    const w = Math.min(W, Math.max(W / MAX_ZOOM, view.value.w / factor));
    const ratio = w / view.value.w;
    return { x: px - (px - view.value.x) * ratio, y: py - (py - view.value.y) * ratio, w };
};

const zoomStep = (factor) => animateTo(viewAround(factor, view.value.x + view.value.w / 2, view.value.y + view.value.h / 2));
const resetZoom = () => animateTo({ x: 0, y: 0, w: W });

// Fit one or more counties in view with some air around them.
const zoomToCounties = async (ids) => {
    await nextTick();
    const boxes = ids.map((id) => svgEl.value?.querySelector(`[data-county="${id}"]`)?.getBBox()).filter(Boolean);
    if (!boxes.length) return;
    const left = Math.min(...boxes.map((box) => box.x));
    const top = Math.min(...boxes.map((box) => box.y));
    const right = Math.max(...boxes.map((box) => box.x + box.width));
    const bottom = Math.max(...boxes.map((box) => box.y + box.height));
    const width = right - left;
    const height = bottom - top;
    const w = Math.max(width * 1.8, (height * 1.8) * (W / H), W / 6);
    animateTo({ x: left + width / 2 - w / 2, y: top + height / 2 - (w * (H / W)) / 2, w });
};

const onWheel = (event) => {
    // Plain scrolling stays the page's; Ctrl/Cmd + wheel (or a trackpad pinch) zooms the map.
    if (!event.ctrlKey && !event.metaKey) return;
    event.preventDefault();
    const point = toMap(event.clientX, event.clientY);
    cancelAnimationFrame(frame);
    view.value = clampView(viewAround(Math.exp(-event.deltaY * 0.01), point.x, point.y));
};

// One finger or the mouse drags the map once it is zoomed in. A drag must not count as a click on a county.
const pointers = new Map();
let dragging = false;
let moved = false;
let pinching = false;

const onPointerDown = (event) => {
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY, startX: event.clientX, startY: event.clientY });
    moved = pointers.size > 1;
};

const onPointerMove = (event) => {
    const pointer = pointers.get(event.pointerId);
    if (!pointer) return;
    const dx = event.clientX - pointer.x;
    const dy = event.clientY - pointer.y;
    pointer.x = event.clientX;
    pointer.y = event.clientY;

    if (pinching || pointers.size > 1) {
        moved = true;
        return;
    }

    if (zoom.value <= 1.02) return;
    if (!dragging && Math.hypot(pointer.x - pointer.startX, pointer.y - pointer.startY) < 5) return;
    if (!dragging) {
        dragging = true;
        event.currentTarget.setPointerCapture(event.pointerId);
    }
    moved = true;
    const box = svgEl.value.getBoundingClientRect();
    cancelAnimationFrame(frame);
    view.value = clampView({ x: view.value.x - (dx / box.width) * view.value.w, y: view.value.y - (dy / box.height) * view.value.h, w: view.value.w });
};

const onPointerUp = (event) => {
    pointers.delete(event.pointerId);
    if (pointers.size === 0) {
        dragging = false;
        // The click that follows a drag arrives after this event.
        setTimeout(() => (moved = false), 0);
    }
};

/* Two fingers always belong to the map: pinch to zoom, move both to pan. They are read from
   touch events, because the browser would otherwise take the gesture and zoom the whole page.
   One finger is left alone, so the page still scrolls when the map is not zoomed in. */
let touchGap = 0;
let touchCenter = null;

const twoTouches = (event) => {
    const [a, b] = event.touches;
    return { gap: Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY), x: (a.clientX + b.clientX) / 2, y: (a.clientY + b.clientY) / 2 };
};

const onTouchStart = (event) => {
    if (event.touches.length !== 2) return;
    cancelAnimationFrame(frame);
    const { gap, x, y } = twoTouches(event);
    pinching = true;
    moved = true;
    touchGap = gap;
    touchCenter = { x, y };
};

const onTouchMove = (event) => {
    if (event.touches.length !== 2 || !pinching) return;
    if (event.cancelable) event.preventDefault();

    const { gap, x, y } = twoTouches(event);
    const box = svgEl.value.getBoundingClientRect();
    const point = toMap(x, y);
    const zoomed = clampView(viewAround(touchGap ? gap / touchGap : 1, point.x, point.y));
    // Moving both fingers together pans, too.
    view.value = clampView({
        x: zoomed.x - ((x - touchCenter.x) / box.width) * zoomed.w,
        y: zoomed.y - ((y - touchCenter.y) / box.height) * zoomed.h,
        w: zoomed.w,
    });
    touchGap = gap;
    touchCenter = { x, y };
};

const onTouchEnd = (event) => {
    if (event.touches.length >= 2) return;
    pinching = false;
    touchGap = 0;
    touchCenter = null;
    setTimeout(() => (moved = false), 0);
};

/* ---------- what zooming reveals ----------
   Close up, every county gets its name, and the picked ones get a spotlight: the rest of
   the map fades and their average price and rating appear on the map itself. */
const showNames = computed(() => zoom.value >= 2);
const spotlight = computed(() => [picked.value, second.value].filter(Boolean));
const spotlightShapes = computed(() => shapes.value.filter((county) => spotlight.value.includes(county.id)));
const dimmed = (county) => spotlight.value.length > 0 && !spotlight.value.includes(county.id);

// On phones the preview sits under the map, so bring it into view after a tap.
const phonePreview = ref(null);

const open = async (county) => {
    if (moved) return;

    if (comparing.value) {
        // The first county stays; the click picks (or replaces) the second one.
        if (county.id === picked.value) return;
        second.value = county.id;
        comparison.value = [null, null];
        loadComparison();
        zoomToCounties([picked.value, county.id]);
    } else {
        if (picked.value === county.id) return closePreview();
        picked.value = county.id;
        preview.value = null;
        loadPreview();
        zoomToCounties([county.id]);
    }

    if (window.matchMedia('(max-width: 1023px)').matches) {
        await nextTick();
        phonePreview.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
};

const move = (event) => {
    const box = event.currentTarget.getBoundingClientRect();
    tooltip.value = { x: event.clientX - box.left, y: event.clientY - box.top };
};

// Keyboard focus has no pointer position, so the tooltip follows the county's centroid instead.
const focusCounty = (county, event) => {
    hovered.value = county;
    const svg = event.target.ownerSVGElement;
    const wrap = svg?.parentElement?.getBoundingClientRect();
    const matrix = svg?.getScreenCTM();
    if (!wrap || !matrix) return;
    const point = new DOMPoint(county.cx, county.cy).matrixTransform(matrix);
    tooltip.value = { x: point.x - wrap.left, y: point.y - wrap.top };
};

onBeforeUnmount(() => {
    hovered.value = null;
    cancelAnimationFrame(frame);
});
</script>

<template>
    <Head :title="`${T.page} — EventsHub`" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- Phones: title, then county and filter chips that stay under the app bar while scrolling. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">{{ T.page }}</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">{{ total }} {{ T.many }} în {{ countiesWithListings }} din {{ counties.length }} județe</p>
                </div>
            </header>

            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl space-y-2">
                    <AppSearch v-if="isProviders" v-model="search" compact bordered placeholder="Caută un furnizor după nume…" />
                    <div v-else class="rounded-2xl bg-white p-1 shadow-ivt-soft ring-1 ring-ivt-ink/15">
                        <SearchModalField v-model="selectedCounty" label="Județ" placeholder="Alege județul" title="Alege județul" search-placeholder="Caută un județ…" :icon="IconMapPin" :options="countyOptions" @update:model-value="goToCounty" />
                    </div>
                    <div v-for="row in chipRows" :key="row.key" class="scroll-row !gap-2 !pb-0">
                        <button type="button" :class="chipClass(!filters[row.key])" :aria-pressed="!filters[row.key]" @click="setFilter(row.key, null)">{{ row.all }}</button>
                        <button
                            v-for="option in row.options"
                            :key="option.value"
                            type="button"
                            :class="chipClass(filters[row.key] === option.value)"
                            :aria-pressed="filters[row.key] === option.value"
                            @click="toggle(row.key, option.value)"
                        >
                            <component :is="categoryIcon(option.value)" v-if="row.key === 'category'" class="h-4 w-4" />
                            {{ option.label }}
                        </button>
                    </div>
                </div>
            </div>

            <section class="hidden lg:block relative z-30 pb-8 pt-8 lg:pb-10 lg:pt-10">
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
                    <nav class="flex items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                        <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <Link :href="route(T.listRoute)" class="transition-colors hover:text-primary">{{ T.listLabel }}</Link>
                        <span aria-hidden="true" class="opacity-50">/</span>
                        <span class="text-ivt-ink-soft">Hartă</span>
                    </nav>

                    <div class="mt-8 lg:mt-10">
                        <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 py-1 pl-1.5 pr-3.5 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                            <span class="rounded-full bg-brand px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wider text-white">{{ total }}</span>
                            {{ T.many }} active în {{ countiesWithListings }} din {{ counties.length }} județe
                        </p>

                        <h1 class="mt-6 text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink sm:text-[44px] lg:text-[52px]">
                            Găsește furnizori
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">aproape de tine.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-6 max-w-[480px] text-[15.5px] leading-relaxed text-ivt-ink-soft">
                            Fiecare județ, colorat după câte oferte are. Caută direct localitatea evenimentului sau explorează harta de mai jos.
                        </p>

                        <form
                            class="ring-gradient relative z-20 mt-9 grid max-w-[560px] gap-1.5 rounded-[22px] border border-ivt-line bg-white p-2 shadow-ivt-soft transition-shadow focus-within:shadow-ivt-deep hover:shadow-ivt-deep sm:grid-cols-[1fr_auto]"
                            @submit.prevent="goToCounty"
                        >
                            <SearchModalField
                                v-model="selectedCounty"
                                label="Județ"
                                placeholder="Alege județul"
                                title="Alege județul"
                                search-placeholder="Caută un județ…"
                                :icon="IconMapPin"
                                :options="countyOptions"
                            />
                            <button
                                type="submit"
                                class="btn-brand whitespace-nowrap rounded-2xl px-7 py-3.5 text-sm font-bold disabled:pointer-events-none disabled:opacity-40"
                                :disabled="!selectedCounty"
                            >
                                Vezi {{ T.many }}
                                <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Filters -->
            <section class="sticky top-[110px] z-20 hidden shadow-glow-primary lg:block">
                <div v-if="!isProviders" class="flex items-stretch bg-brand">
                    <p class="relative z-10 flex w-28 flex-none items-center bg-ivt-ink/25 px-6 text-[10.5px] font-bold uppercase tracking-[0.12em] text-white/80 lg:w-32 lg:px-8">Eveniment</p>
                    <div class="group flex min-w-0 flex-1 overflow-hidden py-3.5 [mask-image:linear-gradient(90deg,transparent,#000_6%,#000_94%,transparent)]">
                        <div class="flex flex-none animate-marquee items-center group-hover:[animation-play-state:paused]">
                            <template v-for="copy in 4" :key="copy">
                                <button
                                    v-for="type in eventTypes"
                                    :key="`${copy}-${type.value}`"
                                    type="button"
                                    :tabindex="copy > 1 ? -1 : undefined"
                                    :aria-hidden="copy > 1 ? 'true' : undefined"
                                    :aria-pressed="copy === 1 ? filters.event_type === type.value : undefined"
                                    :class="bandItemClass(filters.event_type === type.value)"
                                    @click="toggle('event_type', type.value)"
                                >
                                    {{ type.label }}
                                    <span class="ml-4 text-white/40" aria-hidden="true">✦</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="flex items-stretch bg-ivt-ink" :class="!isProviders && 'border-t border-white/10'">
                    <p class="relative z-10 flex w-28 flex-none items-center bg-white/5 px-6 text-[10.5px] font-bold uppercase tracking-[0.12em] text-white/70 lg:w-32 lg:px-8">Serviciu</p>
                    <div class="group flex min-w-0 flex-1 overflow-hidden py-3.5 [mask-image:linear-gradient(90deg,transparent,#000_6%,#000_94%,transparent)]">
                        <div class="flex flex-none animate-marquee items-center [animation-direction:reverse] group-hover:[animation-play-state:paused]">
                            <template v-for="copy in 2" :key="copy">
                                <button
                                    v-for="category in categories"
                                    :key="`${copy}-${category.slug}`"
                                    type="button"
                                    :tabindex="copy === 2 ? -1 : undefined"
                                    :aria-hidden="copy === 2 ? 'true' : undefined"
                                    :aria-pressed="copy === 1 ? filters.category === category.slug : undefined"
                                    :class="bandItemClass(filters.category === category.slug)"
                                    @click="toggle('category', category.slug)"
                                >
                                    <component :is="categoryIcon(category.slug)" class="h-5 w-5 text-ivt-accent-light" stroke-width="1.75" />
                                    {{ category.name }}
                                    <span class="ml-4 text-white/40" aria-hidden="true">✦</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Map + ranking -->
            <section id="harta" class="mx-auto grid max-w-[1600px] scroll-mt-48 gap-6 px-3 py-4 lg:grid-cols-[1fr_360px] lg:gap-8 lg:px-8 lg:py-12">
                <div class="min-w-0">
                    <!-- Date and colour mode -->
                    <div class="mb-3 flex flex-wrap items-stretch gap-2 sm:gap-3">
                        <label v-if="isProviders" class="hidden min-w-[200px] flex-1 items-center gap-2.5 rounded-2xl bg-white px-4 shadow-ivt-soft ring-1 ring-ivt-ink/10 focus-within:ring-ivt-ink/30 sm:max-w-sm lg:flex">
                            <IconMagnifyingGlass class="h-4 w-4 flex-none text-ivt-ink-faint" />
                            <input v-model="search" type="search" placeholder="Caută un furnizor după nume…" aria-label="Caută un furnizor" autocomplete="off" class="w-full min-w-0 border-0 bg-transparent p-0 py-3 text-[14px] font-semibold text-ivt-ink placeholder:font-medium placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0 [&::-webkit-search-cancel-button]:hidden" />
                        </label>
                        <div v-if="!isProviders" class="min-w-[200px] flex-1 rounded-2xl bg-white shadow-ivt-soft ring-1 ring-ivt-ink/10 sm:max-w-sm">
                            <DateField
                                v-model="availableOn"
                                label="Data evenimentului"
                                placeholder="Oricând"
                                @change="setFilter('available_on', $event)"
                            />
                        </div>
                        <div class="flex flex-1 items-center gap-1 rounded-2xl bg-ivt-paper-3 p-1 sm:flex-none" role="radiogroup" aria-label="Ce arată harta">
                            <button
                                v-for="item in MODES"
                                :key="item.key"
                                type="button"
                                role="radio"
                                :aria-checked="mode === item.key"
                                class="flex-1 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-[13px] font-semibold transition-all sm:flex-none"
                                :class="mode === item.key ? 'bg-white text-ivt-ink shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                                @click="mode = item.key"
                            >{{ item.label }}</button>
                        </div>
                    </div>

                    <div v-if="hasFilters" class="mb-4 hidden flex-wrap items-center gap-2 lg:flex">
                        <span class="text-[13px] text-ivt-ink-soft">
                            <strong class="font-semibold text-ivt-ink">{{ label(total) }}</strong> pentru
                        </span>
                        <button
                            v-for="filter in activeFilters"
                            :key="filter.key"
                            type="button"
                            class="group inline-flex items-center gap-1.5 rounded-full bg-primary/[0.08] py-1 pl-3 pr-1.5 text-[13px] font-semibold text-primary transition-colors hover:bg-primary/[0.14]"
                            :aria-label="`Elimină filtrul ${filter.label}`"
                            @click="setFilter(filter.key, null)"
                        >
                            {{ filter.label }}
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-white/70 transition-colors group-hover:bg-white">
                                <IconX class="h-3 w-3" stroke-width="2.5" />
                            </span>
                        </button>
                        <button type="button" class="ml-1 text-[13px] font-semibold text-ivt-ink-faint underline-offset-4 transition-colors hover:text-ivt-ink hover:underline" @click="clearFilters">
                            Șterge tot
                        </button>
                    </div>

                    <div
                        class="relative overflow-hidden rounded-[28px] border border-ivt-line bg-white shadow-ivt-soft"
                        @mousemove="move"
                    >
                        <div
                            class="pointer-events-none absolute inset-0 opacity-60"
                            style="background-image: radial-gradient(rgba(11,16,32,0.08) 1px, transparent 1px); background-size: 18px 18px;"
                        />

                        <!-- Zoom controls -->
                        <div class="absolute right-3 top-3 z-10 flex flex-col overflow-hidden rounded-2xl bg-white shadow-ivt-soft ring-1 ring-ivt-ink/10 sm:right-4 sm:top-4">
                            <button type="button" class="flex h-11 w-11 items-center justify-center text-ivt-ink transition-colors hover:bg-ivt-paper-2 active:bg-ivt-paper-3 disabled:opacity-30" aria-label="Mărește harta" :disabled="zoom >= MAX_ZOOM - 0.05" @click="zoomStep(1.8)">
                                <IconPlus class="h-5 w-5" stroke-width="2.25" />
                            </button>
                            <button type="button" class="flex h-11 w-11 items-center justify-center border-t border-ivt-line text-ivt-ink transition-colors hover:bg-ivt-paper-2 active:bg-ivt-paper-3 disabled:opacity-30" aria-label="Micșorează harta" :disabled="zoom <= 1.02" @click="zoomStep(1 / 1.8)">
                                <IconMinus class="h-5 w-5" stroke-width="2.25" />
                            </button>
                            <button type="button" class="flex h-11 w-11 items-center justify-center border-t border-ivt-line text-ivt-ink transition-colors hover:bg-ivt-paper-2 active:bg-ivt-paper-3 disabled:opacity-30" aria-label="Resetează zoom-ul" :disabled="zoom <= 1.02" @click="resetZoom">
                                <IconArrowsClockwise class="h-[18px] w-[18px]" />
                            </button>
                        </div>

                        <div class="relative p-2 transition-opacity duration-300 sm:p-8" :class="loading && 'opacity-50'">
                            <svg
                                ref="svgEl"
                                :viewBox="viewBox"
                                class="h-auto w-full select-none drop-shadow-[0_18px_30px_rgba(11,16,32,0.12)]"
                                :style="{ touchAction: zoom > 1.02 ? 'none' : 'pan-x pan-y' }"
                                role="img"
                                aria-label="Harta României cu numărul de anunțuri pe județ"
                                @wheel="onWheel"
                                @pointerdown="onPointerDown"
                                @pointermove="onPointerMove"
                                @pointerup="onPointerUp"
                                @pointercancel="onPointerUp"
                                @touchstart="onTouchStart"
                                @touchmove="onTouchMove"
                                @touchend="onTouchEnd"
                                @touchcancel="onTouchEnd"
                            >
                                <g stroke="#fff" stroke-width="1.4" stroke-linejoin="round">
                                    <path
                                        v-for="county in shapes"
                                        :key="county.id"
                                        :d="county.d"
                                        :data-county="county.id"
                                        vector-effect="non-scaling-stroke"
                                        :fill="fillFor(county)?.fill ?? ivt['paper-3']"
                                        :fill-opacity="fillFor(county)?.fillOpacity ?? 1"
                                        :class="[
                                            'outline-none transition-[fill-opacity,filter,opacity] duration-300 focus:outline-none',
                                            'cursor-pointer',
                                            dimmed(county) && hovered?.id !== county.id ? 'opacity-40' : '',
                                            hovered && hovered.id !== county.id ? '[filter:saturate(0.6)_opacity(0.75)]' : '',
                                        ]"
                                        :tabindex="0"
                                        :aria-label="`${county.name}: ${label(county.count)}`"
                                        @mouseenter="hovered = county"
                                        @mouseleave="hovered = null"
                                        @focus="focusCounty(county, $event)"
                                        @blur="hovered = null"
                                        @click="open(county)"
                                        @keydown.enter="open(county)"
                                    />
                                </g>

                                <!-- Hovered and picked counties redrawn on top so their outlines aren't clipped by neighbours. -->
                                <path
                                    v-if="hoveredShape"
                                    :d="hoveredShape.d"
                                    vector-effect="non-scaling-stroke"
                                    fill="none"
                                    :stroke="ivt.ink"
                                    stroke-width="2"
                                    stroke-linejoin="round"
                                    class="pointer-events-none"
                                />
                                <path
                                    v-if="secondCounty"
                                    :d="secondCounty.d"
                                    vector-effect="non-scaling-stroke"
                                    fill="none"
                                    :stroke="primary.DEFAULT"
                                    stroke-width="3.5"
                                    stroke-linejoin="round"
                                    class="pointer-events-none"
                                />
                                <path
                                    v-if="pickedCounty"
                                    :d="pickedCounty.d"
                                    vector-effect="non-scaling-stroke"
                                    fill="none"
                                    :stroke="ivt.ink"
                                    stroke-width="3.5"
                                    stroke-linejoin="round"
                                    class="pointer-events-none"
                                />

                                <!-- Pins: one per town of the picked county, bigger where there is more. -->
                                <g :style="{ '--zs': zoomRoot }" font-family="Inter, sans-serif">
                                    <g v-for="pin in pins" :key="pin.name" class="cursor-pointer" :transform="`translate(${pin.x} ${pin.y})`" role="link" :aria-label="`${pin.name}: ${pin.count}`" @click.stop="openPin(pin)" @pointerdown.stop @touchstart.stop>
                                        <title>{{ pin.name }} · {{ pin.count }}</title>
                                        <circle :r="(11 + pin.weight * 7) / zoomRoot" fill="#fff" fill-opacity="0.95" stroke="none" />
                                        <circle :r="(7 + pin.weight * 6) / zoomRoot" :fill="primary.DEFAULT" />
                                        <text v-if="zoom >= 2.5" class="pointer-events-none [font-size:calc(10px/var(--zs))]" text-anchor="middle" :y="-(16 + pin.weight * 8) / zoomRoot" font-weight="600" :fill="ivt.ink" stroke="#fff" :stroke-width="3 / zoomRoot" stroke-linejoin="round" paint-order="stroke">{{ pin.name }}</text>
                                    </g>
                                </g>

                                <g class="pointer-events-none" text-anchor="middle" font-weight="700" font-family="Inter, sans-serif" :style="{ '--zs': zoomRoot }">
                                    <!-- The number of each county; sizes and offsets shrink with the zoom so they never pile up. -->
                                    <text
                                        v-for="county in labelled"
                                        :key="county.id"
                                        class="transition-opacity duration-300 [font-size:calc(14px/var(--zs))] max-lg:[font-size:calc(22px/var(--zs))]"
                                        :x="county.cx"
                                        :y="county.cy + (5 + (LABEL_OFFSET_Y[county.name] ?? 0)) / zoomRoot"
                                        :opacity="dimmed(county) ? 0.35 : 1"
                                        :fill="intensity(county) > 0.45 && !LABEL_OFFSET_Y[county.name] ? ivt.paper : primary.DEFAULT"
                                    >{{ shortValue(county) }}</text>

                                    <!-- Names, once you are close enough to read them, and always for the picked counties. -->
                                    <template v-for="county in shapes" :key="`name-${county.id}`">
                                        <text
                                            v-if="showNames || spotlight.includes(county.id)"
                                            class="[font-size:calc(10px/var(--zs))] max-lg:[font-size:calc(15px/var(--zs))]"
                                            :x="county.cx"
                                            :y="county.cy + (-9 + (LABEL_OFFSET_Y[county.name] ?? 0)) / zoomRoot"
                                            :opacity="dimmed(county) ? 0.45 : 1"
                                            font-weight="600"
                                            :fill="ivt.ink"
                                            stroke="#fff"
                                            :stroke-width="3 / zoomRoot"
                                            stroke-linejoin="round"
                                            paint-order="stroke"
                                        >{{ county.name }}</text>
                                    </template>

                                    <!-- Average price and rating of the picked counties, right on the map. -->
                                    <template v-for="county in spotlightShapes" :key="`spot-${county.id}`">
                                        <text
                                            v-if="county.avg_price"
                                            class="[font-size:calc(10px/var(--zs))] max-lg:[font-size:calc(15px/var(--zs))]"
                                            :x="county.cx"
                                            :y="county.cy + 19 / zoomRoot"
                                            font-weight="600"
                                            :fill="ivt.ink"
                                            stroke="#fff"
                                            :stroke-width="3 / zoomRoot"
                                            stroke-linejoin="round"
                                            paint-order="stroke"
                                        >≈ {{ lei(county.avg_price) }}</text>
                                        <text
                                            v-if="county.avg_rating"
                                            class="[font-size:calc(10px/var(--zs))] max-lg:[font-size:calc(15px/var(--zs))]"
                                            :x="county.cx"
                                            :y="county.cy + (county.avg_price ? 32 : 19) / zoomRoot"
                                            font-weight="600"
                                            :fill="ivt.ink"
                                            stroke="#fff"
                                            :stroke-width="3 / zoomRoot"
                                            stroke-linejoin="round"
                                            paint-order="stroke"
                                        >★ {{ county.avg_rating.toFixed(1) }}</text>
                                    </template>
                                </g>
                            </svg>
                        </div>

                        <Transition
                            enter-active-class="transition duration-150 ease-out"
                            enter-from-class="opacity-0 scale-95"
                            leave-active-class="transition duration-100 ease-in"
                            leave-to-class="opacity-0"
                        >
                            <div
                                v-if="hovered"
                                class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full max-lg:hidden"
                                :style="{ left: `${tooltip.x}px`, top: `${tooltip.y - 14}px` }"
                            >
                                <div class="min-w-[150px] rounded-2xl bg-ivt-ink px-4 py-3 text-ivt-on-dark shadow-ivt-deep">
                                    <p class="flex items-center gap-1.5 text-[13px] font-bold">
                                        <IconMapPin class="h-3.5 w-3.5 text-ivt-accent-bright" stroke-width="2" />
                                        {{ hovered.name }}
                                    </p>
                                    <p class="mt-1 font-display text-xl leading-none text-ivt-accent-bright">{{ valueOf(hovered) === null ? '–' : formatValue(hovered) }}</p>
                                    <p class="mt-1 text-[11.5px] text-ivt-on-dark-dim">
                                        {{ hovered.count ? `${label(hovered.count)} · ${share(hovered.count)}% din total` : `Niciun ${T.one} încă` }}
                                    </p>
                                    <p v-if="mode !== 'price' && hovered.avg_price" class="mt-0.5 text-[11.5px] text-ivt-on-dark-dim">Preț mediu {{ lei(hovered.avg_price) }}</p>
                                    <p v-if="mode !== 'rating' && hovered.avg_rating" class="mt-0.5 text-[11.5px] text-ivt-on-dark-dim">Rating mediu {{ hovered.avg_rating.toFixed(1) }} ★</p>
                                </div>
                                <div class="mx-auto h-2 w-3 bg-ivt-ink [clip-path:polygon(0_0,100%_0,50%_100%)]" />
                            </div>
                        </Transition>

                        <div class="relative flex flex-wrap items-center justify-between gap-3 border-t border-ivt-line bg-ivt-paper-2/50 px-5 py-3.5 sm:px-8">
                            <div class="flex items-center gap-3 text-[12px] font-medium text-ivt-ink-faint">
                                <span>{{ modeInfo.legend[0] }}</span>
                                <span class="h-2 w-32 rounded-full sm:w-44" style="background: linear-gradient(to right, rgba(90,24,214,0.18), rgba(90,24,214,1));" />
                                <span>{{ modeInfo.legend[1] }}</span>
                            </div>
                            <p class="text-[12px] text-ivt-ink-faint lg:hidden">Două degete pentru zoom și mutare</p>
                            <p class="hidden text-[12px] text-ivt-ink-faint lg:block">Click pe un județ pentru {{ T.many }} · Ctrl + scroll pentru zoom · trage ca să muți harta</p>
                        </div>

                        <div ref="phonePreview" class="relative scroll-mb-24 border-t border-ivt-line p-3 lg:hidden">
                            <CountyCompare v-if="pickedCounty && comparing" :kind="kind" :a="pickedCounty" :b="secondCounty" :total="total" :preview-a="comparison[0]" :preview-b="comparison[1]" :href-a="listingsUrl(pickedCounty)" :href-b="secondCounty ? listingsUrl(secondCounty) : null" @close="stopCompare" @swap="swapCounties" />
                            <CountyPreview v-else-if="pickedCounty" :county="pickedCounty" :preview="preview" :loading="previewLoading" :kind="kind" :href="listingsUrl(pickedCounty)" :can-alert="canAlert" :has-alert="hasAlert" :guest="isGuest" :alerting="alerting" @close="closePreview" @alert="createAlert" @compare="startCompare" />
                            <p v-else class="py-3 text-center text-[13px] text-ivt-ink-faint">Atinge un județ pe hartă ca să vezi {{ T.many }}.</p>
                        </div>
                    </div>
                </div>

                <aside class="flex flex-col gap-6 lg:h-fit" :class="hasFilters && 'lg:mt-12'">
                    <Transition
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-y-2"
                        leave-active-class="transition duration-100 ease-in"
                        leave-to-class="opacity-0"
                    >
                        <div v-if="pickedCounty" class="hidden rounded-[28px] border border-ivt-line bg-white p-5 shadow-ivt-soft lg:block">
                            <CountyCompare v-if="comparing" :kind="kind" :a="pickedCounty" :b="secondCounty" :total="total" :preview-a="comparison[0]" :preview-b="comparison[1]" :href-a="listingsUrl(pickedCounty)" :href-b="secondCounty ? listingsUrl(secondCounty) : null" @close="stopCompare" @swap="swapCounties" />
                            <CountyPreview v-else :county="pickedCounty" :preview="preview" :loading="previewLoading" :kind="kind" :href="listingsUrl(pickedCounty)" :can-alert="canAlert" :has-alert="hasAlert" :guest="isGuest" :alerting="alerting" @close="closePreview" @alert="createAlert" @compare="startCompare" />
                        </div>
                    </Transition>

                    <div class="rounded-[28px] border border-ivt-line bg-white p-4 shadow-ivt-soft lg:p-6">
                        <div class="flex items-baseline justify-between">
                            <h2 class="font-display text-[22px] tracking-tight">{{ modeInfo.ranking }}</h2>
                            <span v-if="ranking.length" class="text-[11px] font-bold uppercase tracking-[0.12em] text-ivt-ink-faint">{{ modeInfo.unit }}</span>
                        </div>

                        <ol v-if="ranking.length" class="mt-4 space-y-0.5">
                            <li v-for="(county, index) in ranking" :key="county.id">
                                <Link
                                    :href="listingsUrl(county)"
                                    class="group relative block rounded-xl px-3 py-2.5 transition-colors"
                                    :class="[hovered?.id === county.id || picked === county.id ? 'bg-ivt-paper-2' : 'hover:bg-ivt-paper-2']"
                                    @click.prevent="open(county)"
                                    @mouseenter="hovered = county"
                                    @mouseleave="hovered = null"
                                >
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-6 w-6 flex-none items-center justify-center rounded-full text-[11px] font-bold tabular-nums"
                                            :class="index < 3 ? 'bg-ivt-ink text-ivt-accent-bright' : 'bg-ivt-paper-3 text-ivt-ink-soft'"
                                        >{{ index + 1 }}</span>
                                        <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ county.name }}</span>
                                        <span class="text-sm font-bold tabular-nums text-primary">{{ formatValue(county) }}</span>
                                        <IconArrowRight class="h-3.5 w-3.5 -translate-x-1 text-ivt-ink-faint opacity-0 transition-all group-hover:translate-x-0 group-hover:opacity-100" stroke-width="2" />
                                    </div>
                                    <div class="ml-9 mt-1.5 h-1 overflow-hidden rounded-full bg-ivt-paper-3">
                                        <div class="h-full rounded-full bg-primary transition-[width] duration-500" :style="{ width: `${(0.12 + 0.88 * intensity(county)) * 100}%`, opacity: 0.35 + 0.65 * intensity(county) }" />
                                    </div>
                                </Link>
                            </li>
                        </ol>

                        <div v-else class="mt-5 rounded-2xl border border-dashed border-ivt-line bg-ivt-paper-2/50 px-5 py-8 text-center">
                            <IconMapPin class="mx-auto h-6 w-6 text-ivt-ink-faint" />
                            <p class="mt-2 text-sm text-ivt-ink-soft">
                                {{ hasFilters ? `Niciun ${T.one} pentru filtrele alese.` : `Nu există încă ${T.many}.` }}
                            </p>
                            <button v-if="hasFilters" type="button" class="mt-3 text-[13px] font-semibold text-primary hover:underline" @click="clearFilters">
                                Șterge filtrele
                            </button>
                        </div>
                    </div>

                    <Link
                        :href="isProviders ? route('providers.index', { category_ids: filters.category ? categories.filter((item) => item.slug === filters.category).map((item) => item.id) : undefined }) : route('listings.index', { category: filters.category || undefined, event_type: filters.event_type || undefined })"
                        class="group relative overflow-hidden rounded-[28px] bg-ivt-ink p-6 text-ivt-on-dark shadow-ivt-deep"
                    >
                        <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-ivt-blue/20 blur-3xl transition-transform duration-500 group-hover:scale-125" />
                        <div class="relative flex items-start justify-between gap-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-ivt-accent-bright">
                                <IconSquaresFour class="h-5 w-5" />
                            </span>
                            <IconArrowUpRight class="h-5 w-5 text-ivt-on-dark-dim transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-ivt-accent-bright" />
                        </div>
                        <p class="relative mt-5 font-display text-[22px] leading-tight">Preferi o listă?</p>
                        <p class="relative mt-1.5 text-[13.5px] leading-relaxed text-ivt-on-dark-dim">
                            {{ isProviders ? `Vezi toți furnizorii${hasFilters ? ' din categoria aleasă' : ''}, cu portofolii, prețuri și recenzii.` : `Vezi toate anunțurile${hasFilters ? ' cu aceste filtre' : ''}, cu prețuri, recenzii și disponibilitate.` }}
                        </p>
                    </Link>
                </aside>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
