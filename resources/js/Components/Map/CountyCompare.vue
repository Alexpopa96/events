<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconArrowRight, IconArrowsDownUp, IconCheck, IconX } from '@/icons';

/* Two counties side by side: how many listings, what they cost, how well they are rated,
   and what kind of services each is made of. `b` is null until the second one is picked. */
const props = defineProps({
    a: { type: Object, required: true },
    b: { type: Object, default: null },
    total: { type: Number, default: 0 },
    // The preview answers for each county, null while loading.
    previewA: { type: Object, default: null },
    previewB: { type: Object, default: null },
    hrefA: { type: String, required: true },
    hrefB: { type: String, default: null },
    kind: { type: String, default: 'listings' },
});

defineEmits(['close', 'swap']);

const noun = props.kind === 'providers' ? { cap: 'Furnizori', all: 'Din toți furnizorii' } : { cap: 'Anunțuri', all: 'Din toate anunțurile' };
const lei = (value) => `${value.toLocaleString('ro-RO')} RON`;
const share = (count) => (props.total ? `${Math.round((count / props.total) * 100)}%` : '–');

// better: which side wins; null when neither is "better" (just context).
const rows = computed(() => {
    if (!props.b) return [];
    const { a, b } = props;
    return [
        { key: 'count', label: noun.cap, a: a.count, b: b.count, better: 'high', format: (v) => String(v) },
        { key: 'price', label: 'Preț mediu', a: a.avg_price, b: b.avg_price, better: 'low', format: lei },
        { key: 'rating', label: 'Rating mediu', a: a.avg_rating, b: b.avg_rating, better: 'high', format: (v) => `${v.toFixed(1)} ★` },
        { key: 'share', label: noun.all, a: a.count, b: b.count, better: null, format: share },
    ].map((row) => {
        const both = row.a != null && row.b != null && row.a !== row.b;
        const winner = both && row.better ? ((row.better === 'high' ? row.a > row.b : row.a < row.b) ? 'a' : 'b') : null;
        const top = Math.max(row.a ?? 0, row.b ?? 0) || 1;
        return { ...row, winner, widthA: ((row.a ?? 0) / top) * 100, widthB: ((row.b ?? 0) / top) * 100 };
    });
});

// The services that matter most across both counties, with how many listings each has.
const categories = computed(() => {
    if (!props.previewA || !props.previewB) return [];
    const names = new Map();
    for (const [side, preview] of [['a', props.previewA], ['b', props.previewB]]) {
        for (const category of preview.categories ?? []) {
            names.set(category.name, { ...(names.get(category.name) ?? { name: category.name, a: 0, b: 0 }), [side]: category.count });
        }
    }
    const list = [...names.values()].sort((x, y) => y.a + y.b - (x.a + x.b)).slice(0, 5);
    const top = Math.max(1, ...list.map((item) => Math.max(item.a, item.b)));
    return list.map((item) => ({ ...item, widthA: (item.a / top) * 100, widthB: (item.b / top) * 100 }));
});
</script>

<template>
    <div aria-live="polite">
        <div class="flex items-center justify-between gap-2">
            <p class="font-display text-[19px] !font-extrabold leading-tight text-ivt-ink">Comparare</p>
            <div class="flex items-center gap-1.5">
                <button v-if="b" type="button" class="flex h-9 w-9 items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft transition-colors hover:text-ivt-ink" aria-label="Inversează județele" @click="$emit('swap')">
                    <IconArrowsDownUp class="h-4 w-4" />
                </button>
                <button type="button" class="flex h-9 w-9 items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft transition-colors hover:text-ivt-ink" aria-label="Închide comparația" @click="$emit('close')">
                    <IconX class="h-4 w-4" />
                </button>
            </div>
        </div>

        <!-- The two counties -->
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div class="min-w-0 rounded-2xl bg-ivt-ink px-3.5 py-3 text-white">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white/60">Județul 1</p>
                <p class="mt-0.5 truncate font-display text-[17px] !font-extrabold">{{ a.name }}</p>
            </div>
            <div v-if="b" class="min-w-0 rounded-2xl bg-primary px-3.5 py-3 text-white">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white/70">Județul 2</p>
                <p class="mt-0.5 truncate font-display text-[17px] !font-extrabold">{{ b.name }}</p>
            </div>
            <div v-else class="flex min-w-0 items-center rounded-2xl border-2 border-dashed border-primary/40 px-3.5 py-3 text-[13px] font-semibold leading-snug text-primary">
                Alege al doilea județ pe hartă
            </div>
        </div>

        <template v-if="b">
            <ul class="mt-4 space-y-3.5">
                <li v-for="row in rows" :key="row.key">
                    <p class="text-center text-[11.5px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">{{ row.label }}</p>
                    <div class="mt-1 grid grid-cols-2 gap-2 text-[14px] font-bold tabular-nums">
                        <span class="inline-flex items-center gap-1 justify-self-start rounded-lg px-1.5 py-0.5" :class="row.winner === 'a' ? 'bg-success-50 text-success-700' : 'text-ivt-ink'">
                            {{ row.a != null && (row.key !== 'count' || row.a) ? row.format(row.a) : '–' }}
                            <IconCheck v-if="row.winner === 'a'" class="h-3.5 w-3.5" stroke-width="3" />
                        </span>
                        <span class="inline-flex items-center gap-1 justify-self-end rounded-lg px-1.5 py-0.5" :class="row.winner === 'b' ? 'bg-success-50 text-success-700' : 'text-ivt-ink'">
                            <IconCheck v-if="row.winner === 'b'" class="h-3.5 w-3.5" stroke-width="3" />
                            {{ row.b != null && (row.key !== 'count' || row.b) ? row.format(row.b) : '–' }}
                        </span>
                    </div>
                    <div class="mt-1.5 grid grid-cols-2 gap-1">
                        <div class="flex h-2 justify-end overflow-hidden rounded-l-full bg-ivt-paper-3"><span class="h-full rounded-l-full bg-ivt-ink transition-[width] duration-500" :style="{ width: `${row.widthA}%` }" /></div>
                        <div class="flex h-2 overflow-hidden rounded-r-full bg-ivt-paper-3"><span class="h-full rounded-r-full bg-primary transition-[width] duration-500" :style="{ width: `${row.widthB}%` }" /></div>
                    </div>
                </li>
            </ul>

            <div class="mt-5 border-t border-ivt-line pt-4">
                <p class="text-center text-[11.5px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Ce servicii găsești</p>
                <ul v-if="categories.length" class="mt-3 space-y-2.5">
                    <li v-for="item in categories" :key="item.name">
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 text-[12.5px]">
                            <span class="font-bold tabular-nums text-ivt-ink">{{ item.a || '–' }}</span>
                            <span class="max-w-[9rem] truncate text-center font-semibold text-ivt-ink-soft">{{ item.name }}</span>
                            <span class="text-right font-bold tabular-nums text-ivt-ink">{{ item.b || '–' }}</span>
                        </div>
                        <div class="mt-1 grid grid-cols-2 gap-1">
                            <div class="flex h-1.5 justify-end overflow-hidden rounded-l-full bg-ivt-paper-3"><span class="h-full rounded-l-full bg-ivt-ink" :style="{ width: `${item.widthA}%` }" /></div>
                            <div class="flex h-1.5 overflow-hidden rounded-r-full bg-ivt-paper-3"><span class="h-full rounded-r-full bg-primary" :style="{ width: `${item.widthB}%` }" /></div>
                        </div>
                    </li>
                </ul>
                <p v-else-if="previewA && previewB" class="mt-3 text-center text-[13px] text-ivt-ink-faint">Niciun serviciu de comparat.</p>
                <div v-else class="mt-3 space-y-2" aria-hidden="true">
                    <span v-for="n in 3" :key="n" class="block h-4 animate-pulse rounded bg-ivt-paper-2" />
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-2">
                <Link :href="hrefA" class="pressable flex h-12 items-center justify-center gap-1.5 rounded-[18px] bg-primary px-2 text-[13px] font-bold text-white transition-shadow hover:shadow-glow-primary">
                    <span class="truncate">{{ a.name }}</span> <IconArrowRight class="h-4 w-4 flex-none" stroke-width="2.5" />
                </Link>
                <Link :href="hrefB" class="pressable flex h-12 items-center justify-center gap-1.5 rounded-[18px] bg-primary px-2 text-[13px] font-bold text-white transition-shadow hover:shadow-glow-primary">
                    <span class="truncate">{{ b.name }}</span> <IconArrowRight class="h-4 w-4 flex-none" stroke-width="2.5" />
                </Link>
            </div>
        </template>
    </div>
</template>
