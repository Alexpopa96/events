<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { IconCaretLeft, IconCaretRight, IconBriefcase, IconProhibit, IconCalendarDays, IconCheckCircle, IconTrash, IconX } from '@/icons';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import Button from '@/Components/Provider/Ui/Button.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import PromoteDay from '@/Components/Provider/PromoteDay.vue';
import { fieldClass } from '@/Composables/useFieldClasses';

const props = defineProps({
    listings: Array,
    selectedListingId: Number,
    blocks: Array,
    promotion: Object,
});

const MONTHS = ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'];
const WEEKDAYS = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
const REASONS = ['Concediu', 'Eveniment privat', 'Mentenanță echipament', 'Indisponibil'];

const pad = (n) => String(n).padStart(2, '0');
const toIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
const fromIso = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d); };
const toIsoDate = (date) => toIso(date.getFullYear(), date.getMonth(), date.getDate());
const formatDate = (iso, opts = { day: 'numeric', month: 'short', year: 'numeric' }) => fromIso(iso).toLocaleDateString('ro-RO', opts);

const today = new Date();
today.setHours(0, 0, 0, 0);
const todayIso = toIsoDate(today);

const viewYear = ref(today.getFullYear());
const viewMonth = ref(today.getMonth());

const blockByDate = computed(() => new Map(props.blocks.map((block) => [block.date, block])));

/* ---------- month data ---------- */
const monthDays = computed(() => {
    const count = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    return Array.from({ length: count }, (_, i) => {
        const iso = toIso(viewYear.value, viewMonth.value, i + 1);
        const date = fromIso(iso);
        return { day: i + 1, iso, weekday: (date.getDay() + 6) % 7, block: blockByDate.value.get(iso) ?? null, past: iso < todayIso };
    });
});

const weeks = computed(() => {
    const lead = monthDays.value[0].weekday;
    const cells = [...Array(lead).fill(null), ...monthDays.value];
    while (cells.length % 7 !== 0) cells.push(null);
    const rows = [];
    for (let i = 0; i < cells.length; i += 7) rows.push(cells.slice(i, i + 7));
    return rows;
});

const stats = computed(() => {
    const upcoming = monthDays.value.filter((cell) => !cell.past);
    return [
        { label: 'Rezervări', value: monthDays.value.filter((c) => c.block?.source === 'offer').length, tone: 'text-primary' },
        { label: 'Blocate manual', value: monthDays.value.filter((c) => c.block?.source === 'manual').length, tone: 'text-danger-600' },
        { label: 'Zile libere', value: upcoming.filter((c) => !c.block).length, tone: 'text-success-600' },
    ];
});

const isCurrentMonth = computed(() => viewYear.value === today.getFullYear() && viewMonth.value === today.getMonth());
const canGoPrev = computed(() => !isCurrentMonth.value && (viewYear.value > today.getFullYear() || viewMonth.value > today.getMonth()));

const shiftMonth = (delta) => {
    const d = new Date(viewYear.value, viewMonth.value + delta, 1);
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
};
const goToday = () => { viewYear.value = today.getFullYear(); viewMonth.value = today.getMonth(); };

/* ---------- selection ---------- */
const selected = ref(new Set());          // free days to block
const selectedBlocked = ref(new Set());   // manual block ids to release
const rangeMode = ref(false);
const anchor = ref(null);
const note = ref('');
const busy = ref(false);
const allListings = ref(false);            // apply blocking / unblocking to every service

// Arriving from a listing's edit page, its card may be off screen.
const rail = ref(null);
onMounted(() => {
    const active = rail.value?.querySelector('[aria-pressed="true"]');
    if (active) rail.value.scrollLeft = active.offsetLeft - rail.value.offsetLeft - 4;
});

const showListing = (id) => {
    if (id === props.selectedListingId) return;
    router.get(route('provider.availability.index'), { listing: id }, { preserveState: true, preserveScroll: true, replace: true });
};

// A selection belongs to the calendar it was made on.
watch(() => props.selectedListingId, () => { clearSelection(); allListings.value = false; });

const hasSelection = computed(() => selected.value.size || selectedBlocked.value.size);

const toggleIn = (setRef, value) => {
    const next = new Set(setRef.value);
    next.has(value) ? next.delete(value) : next.add(value);
    setRef.value = next;
};

const selectableFree = (cell) => cell && !cell.past && !cell.block;

const addRange = (fromIsoStr, toIsoStr) => {
    const [a, b] = fromIsoStr <= toIsoStr ? [fromIsoStr, toIsoStr] : [toIsoStr, fromIsoStr];
    const next = new Set(selected.value);
    for (let d = fromIso(a); toIsoDate(d) <= b; d.setDate(d.getDate() + 1)) {
        const iso = toIsoDate(d);
        const block = blockByDate.value.get(iso);
        if (iso >= todayIso && !block) next.add(iso);
    }
    selected.value = next;
};

const onDayClick = (cell, event) => {
    if (!cell || cell.past) return;

    if (cell.block) {
        // A booking is released one at a time, after a confirmation. A manual block joins the selection.
        if (cell.block.source === 'offer') blockToRemove.value = cell.block;
        else toggleIn(selectedBlocked, cell.block.id);
        return;
    }

    if ((event.shiftKey || rangeMode.value) && anchor.value) {
        addRange(anchor.value, cell.iso);
        anchor.value = rangeMode.value ? null : cell.iso;
        return;
    }

    toggleIn(selected, cell.iso);
    anchor.value = cell.iso;
};

const clearSelection = () => {
    selected.value = new Set();
    selectedBlocked.value = new Set();
    anchor.value = null;
    note.value = '';
};

const addDays = (isos) => {
    const next = new Set(selected.value);
    isos.forEach((iso) => next.add(iso));
    selected.value = next;
};

const quickPicks = computed(() => {
    const free = monthDays.value.filter((cell) => selectableFree(cell));
    const nextDays = (count) => Array.from({ length: count }, (_, i) => {
        const d = new Date(today); d.setDate(d.getDate() + i);
        return toIsoDate(d);
    }).filter((iso) => !blockByDate.value.has(iso));

    return [
        { label: 'Weekendurile lunii', run: () => addDays(free.filter((c) => c.weekday >= 5).map((c) => c.iso)), disabled: !free.some((c) => c.weekday >= 5) },
        { label: 'Zilele lucrătoare', run: () => addDays(free.filter((c) => c.weekday < 5).map((c) => c.iso)), disabled: !free.some((c) => c.weekday < 5) },
        { label: 'Toată luna', run: () => addDays(free.map((c) => c.iso)), disabled: !free.length },
        { label: 'Următoarele 7 zile', run: () => addDays(nextDays(7)), disabled: false },
        { label: 'Următoarele 14 zile', run: () => addDays(nextDays(14)), disabled: false },
    ];
});

// A weekday header selects that weekday for the whole month (every Saturday, say).
const selectWeekday = (index) => addDays(monthDays.value.filter((c) => selectableFree(c) && c.weekday === index).map((c) => c.iso));

const manualBlocksInMonth = computed(() => monthDays.value.filter((c) => c.block?.source === 'manual' && !c.past).map((c) => c.block.id));
const selectAllBlockedInMonth = () => { selectedBlocked.value = new Set(manualBlocksInMonth.value); };

/* ---------- actions ---------- */
const blockSelected = () => {
    if (!selected.value.size || busy.value) return;
    busy.value = true;
    router.post(route('provider.availability.store'), {
        listing_ids: allListings.value ? props.listings.map((listing) => listing.id) : [props.selectedListingId],
        dates: [...selected.value].sort(),
        note: note.value.trim() || null,
    }, {
        preserveScroll: true,
        onSuccess: () => { selected.value = new Set(); note.value = ''; anchor.value = null; },
        onFinish: () => { busy.value = false; },
    });
};

const releaseSelected = () => {
    if (!selectedBlocked.value.size || busy.value) return;
    busy.value = true;
    router.delete(route('provider.availability.bulk-destroy'), {
        data: { ids: [...selectedBlocked.value], all_listings: allListings.value },
        preserveScroll: true,
        onSuccess: () => { selectedBlocked.value = new Set(); },
        onFinish: () => { busy.value = false; },
    });
};

const blockToRemove = ref(null);
const removing = ref(false);

const removeBlock = () => {
    removing.value = true;
    router.delete(route('provider.availability.destroy', blockToRemove.value.id), {
        preserveScroll: true,
        onFinish: () => { removing.value = false; blockToRemove.value = null; },
    });
};

const confirmDialogOpen = computed({
    get: () => !!blockToRemove.value,
    set: (open) => { if (!open) blockToRemove.value = null; },
});

const dialogMessage = computed(() => blockToRemove.value?.source === 'offer'
    ? 'Această zi e ocupată de o ofertă acceptată. Deblocând-o, calendarul nu va mai reflecta acea rezervare.'
    : 'Clienții vor putea din nou să te vadă disponibil în această zi.');

/* ---------- side lists ---------- */
const tab = ref('bookings');
const upcoming = (source) => props.blocks.filter((b) => b.source === source && b.date >= todayIso);
const bookings = computed(() => upcoming('offer').slice(0, 20));
const manualBlocks = computed(() => upcoming('manual').slice(0, 40));
const tabs = computed(() => [
    { key: 'bookings', label: 'Rezervări', count: upcoming('offer').length },
    { key: 'manual', label: 'Blocate', count: upcoming('manual').length },
]);

const cellClass = (cell) => {
    if (cell.past) return 'cursor-not-allowed text-ivt-ink-faint/60';
    if (cell.block?.source === 'offer') return 'bg-primary text-white shadow-sm shadow-primary/30 hover:brightness-110';
    if (cell.block) return selectedBlocked.value.has(cell.block.id)
        ? 'bg-danger-500 text-white ring-2 ring-danger-300'
        : 'bg-danger-100 text-danger-700 hover:bg-danger-200';
    if (selected.value.has(cell.iso)) return 'bg-primary/15 text-primary ring-2 ring-primary';
    return 'text-ivt-ink hover:bg-ivt-paper-2';
};
</script>

<template>
    <ProviderLayout title="Calendar disponibilitate">
        <Card v-if="!listings.length">
            <EmptyState title="Niciun serviciu activ" description="Fiecare anunț are calendarul lui. Apare aici după ce este aprobat și activ." :icon="IconCalendarDays" class="!border-0" />
        </Card>

        <section v-if="listings.length" class="mb-5" aria-labelledby="calendar-services">
            <div class="mb-2 flex items-baseline justify-between gap-3">
                <h2 id="calendar-services" class="text-sm font-semibold text-ivt-ink">Calendarul serviciului</h2>
                <p class="text-xs text-ivt-ink-faint">{{ listings.length }} {{ listings.length === 1 ? 'serviciu' : 'servicii' }}</p>
            </div>
            <div ref="rail" class="-mx-1 flex snap-x gap-3 overflow-x-auto px-1 pb-2 pt-1">
                <button
                    v-for="listing in listings"
                    :key="listing.id"
                    type="button"
                    :aria-pressed="listing.id === selectedListingId"
                    class="group flex w-72 flex-none snap-start items-center gap-3 rounded-2xl border p-2.5 pr-3.5 text-left shadow-sm transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    :class="listing.id === selectedListingId ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-ivt-line bg-white hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md'"
                    @click="showListing(listing.id)"
                >
                    <span class="flex h-14 w-14 flex-none items-center justify-center overflow-hidden rounded-xl bg-primary/10 text-primary">
                        <img v-if="listing.cover_url" :src="listing.cover_url" alt="" loading="lazy" class="h-full w-full object-cover" />
                        <IconCalendarDays v-else class="h-6 w-6" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-ivt-ink" :title="listing.title">{{ listing.title }}</span>
                        <span class="block truncate text-xs text-ivt-ink-soft">{{ listing.category }}</span>
                        <span class="mt-1 flex items-center gap-1.5 text-[11px] font-semibold" :class="listing.busy_days ? 'text-primary' : 'text-success-600'">
                            <span class="h-1.5 w-1.5 rounded-full bg-current" />
                            {{ listing.busy_days ? `${listing.busy_days} ${listing.busy_days === 1 ? 'zi ocupată' : 'zile ocupate'}` : 'Liber' }}
                        </span>
                    </span>
                    <IconCheckCircle class="h-5 w-5 flex-none text-primary transition-opacity" :class="listing.id === selectedListingId ? 'opacity-100' : 'opacity-0'" />
                </button>
            </div>
        </section>

        <div v-if="listings.length" class="grid items-start gap-5 lg:grid-cols-[21.5rem_1fr]">
            <!-- Calendar -->
            <Card padded class="lg:sticky lg:top-20">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <p class="font-display text-base capitalize text-ivt-ink">{{ MONTHS[viewMonth] }} {{ viewYear }}</p>
                    <div class="flex items-center gap-1">
                        <button v-if="!isCurrentMonth" type="button" class="rounded-full px-2.5 py-1 text-xs font-semibold text-primary transition-colors hover:bg-primary/10" @click="goToday">Azi</button>
                        <button type="button" :disabled="!canGoPrev" aria-label="Luna anterioară" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-ivt-paper-2 disabled:cursor-not-allowed disabled:opacity-30" @click="shiftMonth(-1)">
                            <IconCaretLeft class="h-4 w-4" />
                        </button>
                        <button type="button" aria-label="Luna următoare" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-ivt-paper-2" @click="shiftMonth(1)">
                            <IconCaretRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-0.5 text-center text-[11px] font-semibold text-ivt-ink-faint">
                    <button v-for="(d, i) in WEEKDAYS" :key="i" type="button" class="rounded-md py-1 transition-colors hover:bg-ivt-paper-2 hover:text-primary" :title="'Selectează toate zilele de ' + ['luni', 'marți', 'miercuri', 'joi', 'vineri', 'sâmbătă', 'duminică'][i]" @click="selectWeekday(i)">{{ d }}</button>
                </div>

                <div class="mt-0.5 space-y-0.5">
                    <div v-for="(row, ri) in weeks" :key="ri" class="grid grid-cols-7 gap-0.5">
                        <template v-for="(cell, ci) in row" :key="ci">
                            <div v-if="!cell" class="h-10" />
                            <button
                                v-else
                                type="button"
                                :disabled="cell.past"
                                :title="cell.block?.note ?? cell.block?.lead_title ?? undefined"
                                class="relative flex h-10 items-center justify-center rounded-lg text-sm font-medium transition-colors duration-100"
                                :class="[cellClass(cell), cell.iso === todayIso && !cell.block && !selected.has(cell.iso) ? 'ring-1 ring-primary/50 font-bold text-primary' : '']"
                                @click="onDayClick(cell, $event)"
                            >
                                {{ cell.day }}
                                <span v-if="cell.block && !cell.past" class="absolute bottom-1 h-1 w-1 rounded-full bg-current opacity-60" />
                            </button>
                        </template>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-ivt-ink-soft">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary" /> Rezervare</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-danger-200" /> Blocată</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary/20 ring-1 ring-primary" /> Selectată</span>
                </div>

                <label class="mt-4 flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-ivt-paper-2/60 px-3.5 py-2.5">
                    <span>
                        <span class="block text-sm font-medium text-ivt-ink">Selectare interval</span>
                        <span class="block text-xs text-ivt-ink-soft">Apasă prima și ultima zi. Pe calculator merge și cu Shift.</span>
                    </span>
                    <input v-model="rangeMode" type="checkbox" class="h-5 w-5 flex-none rounded border-ivt-line text-primary focus:ring-primary" @change="anchor = null" />
                </label>
            </Card>

            <div class="min-w-0 space-y-5">
                <!-- Month at a glance -->
                <div class="grid grid-cols-3 gap-3">
                    <Card v-for="stat in stats" :key="stat.label" padded class="!p-4">
                        <p class="text-xs text-ivt-ink-soft">{{ stat.label }}</p>
                        <p class="mt-1 font-display text-2xl font-semibold tabular-nums" :class="stat.tone">{{ stat.value }}</p>
                        <p class="text-[11px] capitalize text-ivt-ink-faint">în {{ MONTHS[viewMonth] }}</p>
                    </Card>
                </div>

                <!-- Actions -->
                <Card padded>
                    <template v-if="hasSelection">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-ivt-ink">
                                <template v-if="selected.size">{{ selected.size }} {{ selected.size === 1 ? 'zi' : 'zile' }} de blocat</template>
                                <template v-if="selected.size && selectedBlocked.size"> · </template>
                                <template v-if="selectedBlocked.size">{{ selectedBlocked.size }} {{ selectedBlocked.size === 1 ? 'zi' : 'zile' }} de deblocat</template>
                            </p>
                            <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-ivt-ink-soft hover:text-ivt-ink" @click="clearSelection"><IconX class="h-3.5 w-3.5" /> Golește selecția</button>
                        </div>

                        <div v-if="selected.size" class="mt-4">
                            <input v-model="note" type="text" maxlength="150" placeholder="Motiv (opțional)" :class="fieldClass" />
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <button v-for="reason in REASONS" :key="reason" type="button" class="rounded-full border px-3 py-1 text-xs font-medium transition-colors" :class="note === reason ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40 hover:text-primary'" @click="note = note === reason ? '' : reason">{{ reason }}</button>
                            </div>
                        </div>

                        <label v-if="listings.length > 1" class="mt-4 flex cursor-pointer items-center gap-2.5 text-sm text-ivt-ink">
                            <input v-model="allListings" type="checkbox" class="h-5 w-5 flex-none rounded border-ivt-line text-primary focus:ring-primary" />
                            Aplică la toate serviciile
                        </label>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <Button v-if="selected.size" :loading="busy" @click="blockSelected"><IconProhibit class="h-4 w-4" /> Blochează</Button>
                            <Button v-if="selectedBlocked.size" variant="outline" :loading="busy" @click="releaseSelected"><IconCheckCircle class="h-4 w-4" /> Deblochează</Button>
                        </div>
                    </template>

                    <template v-else>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-primary"><IconCalendarDays class="h-5 w-5" /></span>
                            <div>
                                <p class="text-sm font-semibold text-ivt-ink">Gestionează disponibilitatea</p>
                                <p class="mt-0.5 text-sm leading-relaxed text-ivt-ink-soft">Apasă zilele din calendar ca să le blochezi. O zi blocată manual se eliberează tot cu o apăsare. Rezervările confirmate apar automat.</p>
                            </div>
                        </div>
                    </template>

                    <div class="mt-4 border-t border-ivt-line pt-4">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">Selecție rapidă</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button v-for="pick in quickPicks" :key="pick.label" type="button" :disabled="pick.disabled" class="rounded-full bg-ivt-paper-2 px-3.5 py-1.5 text-xs font-semibold text-ivt-ink transition-colors hover:bg-primary/10 hover:text-primary disabled:cursor-not-allowed disabled:opacity-40" @click="pick.run">{{ pick.label }}</button>
                            <button v-if="manualBlocksInMonth.length" type="button" class="rounded-full bg-danger-50 px-3.5 py-1.5 text-xs font-semibold text-danger-700 transition-colors hover:bg-danger-100" @click="selectAllBlockedInMonth">Toate zilele blocate din lună</button>
                        </div>
                    </div>
                </Card>

                <PromoteDay
                    :listing-id="selectedListingId"
                    :promotion="promotion"
                    :listing-title="listings.find((listing) => listing.id === selectedListingId)?.title"
                    :busy-dates="blocks.map((block) => block.date)"
                    :day="selected.size === 1 && !selectedBlocked.size ? [...selected][0] : null"
                    :today="todayIso"
                />

                <!-- Lists -->
                <Card>
                    <div class="flex gap-1 border-b border-ivt-line px-3 pt-3">
                        <button v-for="t in tabs" :key="t.key" type="button" class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 pb-2.5 text-sm font-semibold transition-colors" :class="tab === t.key ? 'border-primary text-primary' : 'border-transparent text-ivt-ink-soft hover:text-ivt-ink'" @click="tab = t.key">
                            {{ t.label }}
                            <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums" :class="tab === t.key ? 'bg-primary/10' : 'bg-ivt-paper-2'">{{ t.count }}</span>
                        </button>
                    </div>

                    <div class="p-4 sm:p-5">
                        <template v-if="tab === 'bookings'">
                            <p class="mb-3 text-xs text-ivt-ink-soft">Create automat când accepți o ofertă cu dată de eveniment.</p>
                            <EmptyState v-if="!bookings.length" title="Nicio rezervare confirmată" description="Rezervările apar aici după ce un client acceptă o ofertă." :icon="IconBriefcase" class="!border-0 !py-8" />
                            <ul v-else class="divide-y divide-ivt-line">
                                <li v-for="block in bookings" :key="block.id" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="flex h-11 w-11 flex-none flex-col items-center justify-center rounded-xl bg-primary/10 text-primary">
                                        <span class="text-sm font-bold leading-none tabular-nums">{{ fromIso(block.date).getDate() }}</span>
                                        <span class="text-[10px] font-semibold uppercase leading-tight">{{ formatDate(block.date, { month: 'short' }) }}</span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ivt-ink">{{ block.lead_title ?? block.note ?? 'Rezervare' }}</p>
                                        <p class="text-xs capitalize text-ivt-ink-soft">{{ formatDate(block.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}</p>
                                    </div>
                                    <button type="button" class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-danger-50 hover:text-danger-600" title="Eliberează ziua" aria-label="Eliberează ziua" @click="blockToRemove = block"><IconTrash class="h-4 w-4" /></button>
                                </li>
                            </ul>
                        </template>

                        <template v-else>
                            <EmptyState v-if="!manualBlocks.length" title="Nicio zi blocată" description="Zilele blocate de tine apar aici, cu motivul lor." :icon="IconProhibit" class="!border-0 !py-8" />
                            <ul v-else class="divide-y divide-ivt-line">
                                <li v-for="block in manualBlocks" :key="block.id" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="flex h-11 w-11 flex-none flex-col items-center justify-center rounded-xl bg-danger-50 text-danger-700">
                                        <span class="text-sm font-bold leading-none tabular-nums">{{ fromIso(block.date).getDate() }}</span>
                                        <span class="text-[10px] font-semibold uppercase leading-tight">{{ formatDate(block.date, { month: 'short' }) }}</span>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ivt-ink">{{ block.note || 'Blocată manual' }}</p>
                                        <p class="text-xs capitalize text-ivt-ink-soft">{{ formatDate(block.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}</p>
                                    </div>
                                    <button type="button" class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-danger-50 hover:text-danger-600" title="Deblochează ziua" aria-label="Deblochează ziua" @click="blockToRemove = block"><IconTrash class="h-4 w-4" /></button>
                                </li>
                            </ul>
                        </template>
                    </div>
                </Card>
            </div>
        </div>

        <ConfirmDialog
            v-model:show="confirmDialogOpen"
            title="Deblochezi această zi?"
            :message="dialogMessage"
            confirm-label="Deblochează"
            :processing="removing"
            @confirm="removeBlock"
        />
    </ProviderLayout>
</template>
