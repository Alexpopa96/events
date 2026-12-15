<script setup>
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import { IconChartBar } from '@/icons';
import { chart, ivt } from '@/palette';

const props = defineProps({
    data: {
        type: Array,
        required: true, // [{ date, views, phone_clicks, whatsapp_clicks }], one entry per day
    },
});

// Violet, teal and amber stay apart for colour-blind readers too; violet next to the brand blue did not.
const series = [
    { key: 'views', label: 'Vizualizări', color: chart[0] },
    { key: 'phone_clicks', label: 'Click-uri telefon', color: chart[2] },
    { key: 'whatsapp_clicks', label: 'Click-uri WhatsApp', color: '#D97706' },
];

const ranges = [7, 30];
const range = ref(30);
const hidden = ref([]);
const showTable = ref(false);

const points = computed(() => props.data.slice(-range.value));
const visible = computed(() => series.filter((s) => !hidden.value.includes(s.key)));
const totals = computed(() => Object.fromEntries(series.map((s) => [s.key, points.value.reduce((sum, d) => sum + d[s.key], 0)])));
const hasData = computed(() => props.data.some((d) => series.some((s) => d[s.key] > 0)));

// The last series left on screen cannot be switched off.
const toggle = (key) => {
    if (hidden.value.includes(key)) hidden.value = hidden.value.filter((item) => item !== key);
    else if (visible.value.length > 1) hidden.value = [...hidden.value, key];
};

/* ---------- geometry, in real pixels so text is never stretched ---------- */
const box = ref(null);
const width = ref(720);
const height = 240;
const padding = { top: 12, right: 12, bottom: 26, left: 34 };

let observer;
watch(box, (element) => {
    observer?.disconnect();
    if (!element) return;
    observer = new ResizeObserver(([entry]) => { width.value = Math.max(240, entry.contentRect.width); });
    observer.observe(element);
});
onBeforeUnmount(() => observer?.disconnect());

const innerWidth = computed(() => width.value - padding.left - padding.right);
const innerHeight = height - padding.top - padding.bottom;
const baseline = height - padding.bottom;

// Four equal steps of a round whole number.
const tickStep = computed(() => {
    const max = Math.max(1, ...points.value.flatMap((d) => visible.value.map((s) => d[s.key])));
    const raw = max / 4;
    const magnitude = 10 ** Math.floor(Math.log10(raw));

    return Math.max(1, [1, 2, 5, 10].map((factor) => factor * magnitude).find((value) => value >= raw));
});
const yTicks = computed(() => Array.from({ length: 5 }, (_, i) => tickStep.value * i));

const xFor = (index) => padding.left + (innerWidth.value * index) / Math.max(points.value.length - 1, 1);
const yFor = (value) => baseline - (innerHeight * value) / (tickStep.value * 4);

// Monotone cubic: smooth, without dipping below zero or overshooting a peak.
const linePath = (key) => {
    const p = points.value.map((d, i) => [xFor(i), yFor(d[key])]);
    if (p.length < 2) return '';

    const slopes = p.slice(1).map(([x, y], i) => (y - p[i][1]) / (x - p[i][0]));
    const tangents = p.map((_, i) => {
        const before = slopes[i - 1] ?? slopes[0];
        const after = slopes[i] ?? slopes[slopes.length - 1];

        return before * after <= 0 ? 0 : (2 * before * after) / (before + after);
    });

    return p.slice(1).reduce((path, [x, y], i) => {
        const [px, py] = p[i];
        const third = (x - px) / 3;

        return `${path} C ${px + third} ${py + tangents[i] * third} ${x - third} ${y - tangents[i + 1] * third} ${x} ${y}`;
    }, `M ${p[0][0]} ${p[0][1]}`);
};

const areaPath = (key) => `${linePath(key)} L ${xFor(points.value.length - 1)} ${baseline} L ${xFor(0)} ${baseline} Z`;

const gradientId = `trend-${useId()}`;

const xLabelIndexes = computed(() => {
    const n = points.value.length;
    const count = Math.min(n, Math.max(2, Math.floor(innerWidth.value / 80)));

    return count < 2 ? [0] : [...new Set(Array.from({ length: count }, (_, i) => Math.round((i * (n - 1)) / (count - 1))))];
});

/* ---------- hover and keyboard ---------- */
const hoverIndex = ref(null);
const clamp = (index) => Math.min(Math.max(index, 0), points.value.length - 1);

const onPointerMove = (event) => {
    const x = event.clientX - event.currentTarget.getBoundingClientRect().left;
    hoverIndex.value = clamp(Math.round(((x - padding.left) / innerWidth.value) * (points.value.length - 1)));
};
const moveHover = (delta) => { hoverIndex.value = clamp((hoverIndex.value ?? points.value.length) + delta); };

watch(range, () => { hoverIndex.value = null; });

const hoverPoint = computed(() => (hoverIndex.value === null ? null : points.value[hoverIndex.value] ?? null));
const hoverX = computed(() => (hoverPoint.value ? xFor(hoverIndex.value) : 0));
const tooltipStyle = computed(() => ({
    left: `${hoverX.value}px`,
    transform: hoverX.value > width.value * 0.55 ? 'translateX(calc(-100% - 12px))' : 'translateX(12px)',
}));
</script>

<template>
    <div v-if="!hasData" class="flex h-56 flex-col items-center justify-center rounded-2xl border border-dashed border-ivt-line text-center">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <IconChartBar class="h-5 w-5" />
        </span>
        <p class="mt-3 text-sm font-semibold text-ivt-ink">Încă nu sunt date suficiente</p>
        <p class="mt-1 text-xs text-ivt-ink-soft">Graficul va apărea imediat ce anunțurile tale primesc vizualizări.</p>
    </div>

    <div v-else class="select-none">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-full bg-ivt-paper-2 p-1" role="group" aria-label="Perioadă">
                <button
                    v-for="days in ranges"
                    :key="days"
                    type="button"
                    :aria-pressed="range === days"
                    class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors"
                    :class="range === days ? 'bg-white text-ivt-ink shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                    @click="range = days"
                >
                    {{ days }} zile
                </button>
            </div>
            <button type="button" class="text-xs font-semibold text-ivt-ink-soft hover:text-primary" :aria-expanded="showTable" @click="showTable = !showTable">
                {{ showTable ? 'Vezi graficul' : 'Vezi tabelul' }}
            </button>
        </div>

        <!-- Totals for the period; they are also the legend and switch the lines on and off -->
        <div class="grid gap-2 sm:grid-cols-3">
            <button
                v-for="s in series"
                :key="s.key"
                type="button"
                :aria-pressed="!hidden.includes(s.key)"
                class="min-w-0 rounded-2xl border border-ivt-line px-4 py-3 text-left transition hover:border-primary/30 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20"
                :class="hidden.includes(s.key) ? 'bg-ivt-paper-2/60 opacity-60' : 'bg-white'"
                @click="toggle(s.key)"
            >
                <span class="flex items-center gap-2 text-xs font-medium text-ivt-ink-soft">
                    <span class="h-2.5 w-2.5 flex-none rounded-full border-2" :style="{ borderColor: s.color, backgroundColor: hidden.includes(s.key) ? 'transparent' : s.color }"></span>
                    <span class="truncate">{{ s.label }}</span>
                </span>
                <span class="mt-1 block font-display text-2xl font-semibold tabular-nums text-ivt-ink">{{ totals[s.key].toLocaleString('ro-RO') }}</span>
            </button>
        </div>

        <div v-if="showTable" class="mt-4 max-h-64 overflow-auto rounded-2xl border border-ivt-line">
            <table class="min-w-full text-sm">
                <thead class="sticky top-0 bg-ivt-paper-2 text-left text-xs font-semibold text-ivt-ink-soft">
                    <tr>
                        <th class="px-3 py-2">Ziua</th>
                        <th v-for="s in series" :key="s.key" class="px-3 py-2 text-right">{{ s.label }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ivt-line">
                    <tr v-for="point in [...points].reverse()" :key="point.date">
                        <td class="whitespace-nowrap px-3 py-1.5 text-ivt-ink">{{ point.date }}</td>
                        <td v-for="s in series" :key="s.key" class="px-3 py-1.5 text-right tabular-nums text-ivt-ink">{{ point[s.key] }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-show="!showTable" ref="box" class="relative mt-4">
            <svg
                :width="width"
                :height="height"
                class="block max-w-full touch-pan-y rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                role="img"
                tabindex="0"
                :aria-label="`Evoluția pe ultimele ${range} zile. Săgețile stânga și dreapta parcurg zilele.`"
                @pointermove="onPointerMove"
                @pointerdown="onPointerMove"
                @pointerleave="hoverIndex = null"
                @keydown.left.prevent="moveHover(-1)"
                @keydown.right.prevent="moveHover(1)"
                @blur="hoverIndex = null"
            >
                <defs>
                    <linearGradient v-for="s in series" :id="`${gradientId}-${s.key}`" :key="s.key" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" :stop-color="s.color" stop-opacity="0.18" />
                        <stop offset="100%" :stop-color="s.color" stop-opacity="0" />
                    </linearGradient>
                </defs>

                <g v-for="tick in yTicks" :key="tick">
                    <line :x1="padding.left" :x2="width - padding.right" :y1="yFor(tick)" :y2="yFor(tick)" :stroke="ivt['paper-3']" />
                    <text :x="padding.left - 10" :y="yFor(tick) + 4" text-anchor="end" class="fill-ivt-ink-faint text-[11px] tabular-nums">{{ tick }}</text>
                </g>

                <text
                    v-for="(index, position) in xLabelIndexes"
                    :key="index"
                    :x="xFor(index)"
                    :y="height - 6"
                    :text-anchor="position === 0 ? 'start' : position === xLabelIndexes.length - 1 ? 'end' : 'middle'"
                    class="fill-ivt-ink-faint text-[11px]"
                >{{ points[index]?.date }}</text>

                <!-- Only the first line shown is filled, so the areas never muddy each other -->
                <path v-if="visible.length" :d="areaPath(visible[0].key)" :fill="`url(#${gradientId}-${visible[0].key})`" />
                <path v-for="s in visible" :key="s.key" :d="linePath(s.key)" fill="none" :stroke="s.color" stroke-width="2" stroke-linecap="round" />

                <template v-if="hoverPoint">
                    <line :x1="hoverX" :x2="hoverX" :y1="padding.top" :y2="baseline" :stroke="ivt['ink-faint']" stroke-dasharray="3 3" />
                    <circle v-for="s in visible" :key="s.key" :cx="hoverX" :cy="yFor(hoverPoint[s.key])" r="5" :fill="s.color" stroke="#fff" stroke-width="2" />
                </template>
            </svg>

            <div v-if="hoverPoint" class="pointer-events-none absolute top-0 z-10 min-w-[11rem] rounded-2xl bg-ivt-ink px-3.5 py-2.5 text-ivt-on-dark shadow-xl shadow-ivt-ink/25" :style="tooltipStyle">
                <p class="mb-1.5 text-xs font-semibold text-white">{{ hoverPoint.date }}</p>
                <div v-for="s in visible" :key="s.key" class="flex items-center justify-between gap-4 py-0.5 text-xs">
                    <span class="flex items-center gap-1.5 text-ivt-on-dark-dim">
                        <span class="h-2 w-2 rounded-full ring-1 ring-white/60" :style="{ backgroundColor: s.color }"></span>
                        {{ s.label }}
                    </span>
                    <span class="font-semibold tabular-nums text-white">{{ hoverPoint[s.key] }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
