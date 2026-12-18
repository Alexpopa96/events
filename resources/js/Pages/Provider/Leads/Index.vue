<script setup>
import Button from '@/Components/Provider/Ui/Button.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import RichContent from '@/Components/RichContent.vue';
import { offerStatusMeta } from '@/Composables/useOfferStatus';
import { computed, onBeforeUnmount, ref, watch, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import ChatThread from '@/Components/Messages/ChatThread.vue';
import { usePolling } from '@/Composables/usePolling';
import { IconArrowLeft, IconMoney, IconStorefront, IconCalendarBlank, IconCheckCircle, IconChats, IconClock, IconCurrency, IconEnvelope, IconTray, IconMagnifyingGlass, IconMapPin, IconPhone, IconSparkle, IconX, IconCircleNotch, IconUsers, IconConfetti, IconCheck } from '@/icons';


const props = defineProps({
    leads: Array,
    hasCategories: Boolean,
    chat: { type: Object, default: null },
    // Restored from the URL (?cerere=&tab=&filtru=) so a refresh keeps the same view.
    selected: { type: Number, default: null },
    tab: { type: String, default: 'call' },
    filter: { type: String, default: 'all' },
    q: { type: String, default: '' },
});

const filters = [
    { value: 'all', label: 'Toate' },
    { value: 'new', label: 'Noi' },
    { value: 'contacted', label: 'Contactate' },
];

const activeFilter = ref(props.filter);
const search = ref(props.q);
const selectedId = ref(props.selected);
// On small screens the list and the open request take turns; on lg they sit side by side.
const mobileDetail = ref(props.selected !== null);

// Lowercase and strip diacritics, so "stefan" finds "Ștefan".
const fold = (text) => (text ?? '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

const searched = computed(() => {
    const terms = fold(search.value).split(/\s+/).filter(Boolean);
    if (!terms.length) return props.leads;

    return props.leads.filter((lead) => {
        const haystack = fold([lead.name, lead.email, lead.category, lead.city, lead.county, lead.message].join(' '));
        return terms.every((term) => haystack.includes(term));
    });
});

const counts = computed(() => ({
    all: searched.value.length,
    new: searched.value.filter((lead) => !lead.contacted).length,
    contacted: searched.value.filter((lead) => lead.contacted).length,
}));

const byStatus = (leads) => {
    if (activeFilter.value === 'new') return leads.filter((lead) => !lead.contacted);
    if (activeFilter.value === 'contacted') return leads.filter((lead) => lead.contacted);
    return leads;
};

// What the list shows: status filter + search.
const filteredLeads = computed(() => byStatus(searched.value));

// The open request follows the status filter but NOT the search, so typing in the
// search box narrows the list without swapping out the pane on the right.
const openable = computed(() => byStatus(props.leads));
const current = computed(() => openable.value.find((lead) => lead.id === selectedId.value) ?? openable.value[0] ?? null);

const open = (lead) => {
    selectedId.value = lead.id;
    mobileDetail.value = true;
};

const backToList = () => {
    selectedId.value = null;
    mobileDetail.value = false;
};

const initials = (name) => (name || '?')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const place = (lead) => [lead.city, lead.county].filter(Boolean).join(', ');

const details = (lead) => [
    { label: 'Data evenimentului', value: lead.event_date, hint: countdown(lead), icon: IconCalendarBlank },
    { label: 'Locație', value: place(lead), icon: IconMapPin },
    { label: 'Buget', value: lead.budget_range, icon: IconMoney },
    { label: 'Invitați', value: lead.guest_count, icon: IconUsers },
    { label: 'Tip eveniment', value: lead.event_type, icon: IconConfetti },
].filter((item) => item.value);

// Whole days until the event; null when there is no date.
const daysLeft = (lead) => {
    if (!lead.event_date_iso) return null;
    const midnight = new Date();
    midnight.setHours(0, 0, 0, 0);
    return Math.round((new Date(`${lead.event_date_iso}T00:00`) - midnight) / 86400000);
};

const countdown = (lead) => {
    const days = daysLeft(lead);
    if (days === null) return null;
    if (days < 0) return 'a trecut';
    if (days === 0) return 'azi';
    if (days === 1) return 'mâine';
    return `peste ${days} ${days % 100 === 0 || days % 100 >= 20 ? 'de zile' : 'zile'}`;
};

// Events less than a month away are flagged in the list.
const isSoon = (lead) => {
    const days = daysLeft(lead);
    return days !== null && days >= 0 && days <= 30;
};

const summary = computed(() => [
    { key: 'open', label: 'Cereri deschise', value: props.leads.length, icon: IconTray, filter: 'all' },
    { key: 'new', label: 'Necontactate', value: props.leads.filter((lead) => !lead.contacted).length, icon: IconSparkle, filter: 'new' },
    { key: 'unread', label: 'Mesaje necitite', value: props.leads.reduce((sum, lead) => sum + (lead.thread?.unread ?? 0), 0), icon: IconChats },
    { key: 'offers', label: 'Oferte trimise', value: props.leads.filter((lead) => lead.offer && lead.offer.status !== 'withdrawn').length, icon: IconCurrency },
]);

const quickReplies = [
    'Sunt disponibil pe data respectivă, hai să stabilim detaliile.',
    'Vă trimit oferta în cel mai scurt timp.',
    'Prețul pornește de la suma afișată în anunț, în funcție de detalii poate varia.',
    'Mulțumesc pentru mesaj! Vă răspund în cel mai scurt timp.',
];

/* ---------- contact tabs ---------- */
const allTabs = [
    { key: 'call', label: 'Apel', icon: IconPhone },
    { key: 'email', label: 'Email', icon: IconEnvelope },
    { key: 'chat', label: 'Chat', icon: IconChats },
];

// A client who asked for platform-only contact has no phone or email to show.
const tabs = computed(() => (current.value?.platform_only ? allTabs.filter((item) => !['call', 'email'].includes(item.key)) : allTabs));

const pickedTab = ref(props.tab);
const tab = computed({
    get: () => (tabs.value.some((item) => item.key === pickedTab.value) ? pickedTab.value : 'chat'),
    set: (key) => { pickedTab.value = key; },
});

// A lead can be chatted with when the client has an account and the provider has a
// published listing in that category (the thread hangs off one of those listings).
const canChat = computed(() => (current.value?.message_listings.length ?? 0) > 0);

// The chat prop is fetched on demand for one lead; ignore it if it belongs to another.
const thread = computed(() => (props.chat && props.chat.lead_id === current.value?.id ? props.chat : null));

const chatListingId = ref(null);
watch(current, (lead) => { chatListingId.value = lead?.message_listings?.[0]?.id ?? null; }, { immediate: true });

/* ---------- the offer has its own page ---------- */
const offerAction = computed(() => {
    const lead = current.value;
    if (!lead) return null;
    if (!lead.offer) return lead.offer_listings.length ? 'Fă o contraofertă' : null;
    if (lead.offer.status === 'withdrawn') return 'Trimite din nou oferta';
    return lead.offer.editable ? 'Modifică propunerea' : 'Vezi propunerea';
});

/* ---------- URL state ---------- */
// Selected request, tab and filter live in the query string, so refresh/share restores them.
const query = () => {
    const params = {};
    if (current.value && (selectedId.value !== null || tab.value === 'chat')) params.cerere = current.value.id;
    if (tab.value !== 'call') params.tab = tab.value;
    if (activeFilter.value !== 'all') params.filtru = activeFilter.value;
    if (search.value.trim()) params.q = search.value.trim();
    return params;
};

const sync = () => {
    if (tab.value === 'chat' && current.value && canChat.value) {
        // The chat tab also needs the thread from the server (and keeps it fresh while polling).
        router.get(route('provider.leads.index'), query(), {
            only: ['chat', 'leads', 'unreadMessages'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
        return;
    }

    // Client-side only: rewrites the URL without asking the server for anything.
    router.replace({ url: route('provider.leads.index', query()), preserveState: true, preserveScroll: true });
};

watch([selectedId, tab, activeFilter, () => current.value?.id], sync);
// Typing rewrites the URL too, but not on every keystroke.
let searchTimer = null;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(sync, 300);
});
onBeforeUnmount(() => clearTimeout(searchTimer));

// The chat tab can be the default (platform-only client), with its thread not loaded yet.
onMounted(() => {
    if (tab.value === 'chat' && canChat.value && !thread.value) sync();
});

// New messages arrive instantly over the socket (see ChatThread); this is now just
// a safety net — and it's what re-marks the open thread as read, every 20s instead of 5s.
usePolling(() => tab.value === 'chat' && canChat.value && sync(), 20000, () => tab.value === 'chat');

// Outside the chat tab, still pick up new client messages so the badges stay current.
usePolling(
    () => router.reload({ only: ['leads', 'unreadMessages'], preserveState: true, preserveScroll: true }),
    15000,
    () => !(tab.value === 'chat' && canChat.value),
);

/* ---------- status badges ---------- */
// What needs attention on a request: unread chat first, then who owes the next reply, then contact state.
const statuses = (lead) => {
    const thread = lead.thread;
    const out = [];

    if (thread?.unread) {
        out.push({ key: 'unread', label: `${thread.unread} ${thread.unread === 1 ? 'mesaj nou' : 'mesaje noi'}`, class: 'bg-primary text-white', icon: IconChats });
    } else if (thread?.last_from === 'client') {
        out.push({ key: 'reply', label: 'De răspuns', class: 'bg-warning-100 text-warning-700', icon: IconChats });
    } else if (thread?.last_from === 'me') {
        out.push({ key: 'waiting', label: 'Așteaptă răspuns', class: 'bg-ivt-paper-2 text-ivt-ink-soft', icon: IconClock });
    }

    if (lead.contacted) {
        out.push({ key: 'contacted', label: 'Contactat', class: 'bg-success-100 text-success-700', icon: IconCheckCircle });
    } else if (!thread) {
        out.push({ key: 'new', label: 'Nouă', class: 'bg-ivt-blue/15 text-ivt-blue', icon: IconSparkle });
    }

    if (lead.offer) {
        out.push(offerStatusMeta[lead.offer.status]);
    }

    return out;
};


const needsAttention = (lead) => !!lead.thread?.unread || (!lead.contacted && !lead.thread);

const mailto = (lead) => `mailto:${lead.email}?subject=${encodeURIComponent(`Oferta pentru ${lead.category}`)}`;

const markingContacted = ref(null);

const markContacted = (lead) => {
    if (markingContacted.value) return;
    markingContacted.value = lead.id;
    router.post(route('provider.leads.contacted', lead.id), {}, {
        preserveScroll: true,
        onFinish: () => { markingContacted.value = null; },
    });
};
</script>

<template>
    <ProviderLayout title="Cereri de ofertă">
        <EmptyState
            v-if="!hasCategories"
            :icon="IconStorefront"
            title="Publică un anunț mai întâi"
            description="Publică cel puțin un anunț ca să vezi cererile de ofertă din categoria ta."
        >
            <Button :href="route('provider.listings.index')">Mergi la anunțuri</Button>
        </EmptyState>

        <EmptyState
            v-else-if="!leads.length"
            :icon="IconTray"
            title="Nicio cerere deschisă momentan"
            description="Te anunțăm imediat ce apare o cerere nouă în categoriile tale."
        />

        <div v-else class="flex flex-col gap-4 lg:h-[calc(100vh-8rem)]">
            <!-- Summary: the two request counters double as filters -->
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4" :class="mobileDetail && 'hidden lg:grid'">
                <Card
                    v-for="item in summary"
                    :key="item.key"
                    :as="item.filter ? 'button' : 'div'"
                    :type="item.filter ? 'button' : null"
                    class="flex items-center gap-3 px-4 py-3 text-left transition-colors duration-150"
                    :class="item.filter && 'hover:border-primary/40'"
                    @click="item.filter && (activeFilter = item.filter)"
                >
                    <span
                        class="flex h-10 w-10 flex-none items-center justify-center rounded-full"
                        :class="item.value && ['new', 'unread'].includes(item.key) ? 'bg-brand text-white' : 'bg-primary/10 text-primary'"
                    >
                        <component :is="item.icon" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-xl tabular-nums leading-tight text-ivt-ink">{{ item.value }}</span>
                        <span class="block truncate text-xs text-ivt-ink-soft">{{ item.label }}</span>
                    </span>
                </Card>
            </div>

            <div class="grid min-h-0 flex-1 gap-4 lg:grid-cols-[20rem_1fr] lg:grid-rows-1 xl:grid-cols-[23rem_1fr]">
                <!-- Inbox list -->
                <Card as="section" class="min-h-0 flex-col overflow-hidden" :class="mobileDetail ? 'hidden lg:flex' : 'flex'">
                    <div class="space-y-2.5 border-b border-ivt-line p-3">
                        <div class="relative">
                            <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Caută după nume, oraș, categorie…"
                                aria-label="Caută o cerere"
                                class="w-full rounded-full border-transparent bg-ivt-paper-2 py-2.5 pl-10 pr-9 text-sm text-ivt-ink placeholder:text-ivt-ink-faint focus:border-primary focus:bg-white focus:ring-primary/20 [&::-webkit-search-cancel-button]:appearance-none"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="search = ''"
                                class="absolute right-2.5 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full text-ivt-ink-soft hover:bg-white hover:text-ivt-ink"
                                aria-label="Șterge căutarea"
                            >
                                <IconX class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="flex items-center gap-1 rounded-full bg-ivt-paper-2 p-1" role="tablist">
                            <button
                                v-for="filter in filters"
                                :key="filter.value"
                                type="button"
                                role="tab"
                                :aria-selected="activeFilter === filter.value"
                                @click="activeFilter = filter.value"
                                class="flex flex-1 items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition-all duration-150"
                                :class="activeFilter === filter.value ? 'bg-white text-primary shadow-sm shadow-ivt-ink/10' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                            >
                                {{ filter.label }}
                                <span class="tabular-nums opacity-60">{{ counts[filter.value] }}</span>
                            </button>
                        </div>
                    </div>

                    <ul v-if="filteredLeads.length" class="min-h-0 flex-1 space-y-1 overflow-y-auto p-2">
                        <li v-for="lead in filteredLeads" :key="lead.id">
                            <button
                                type="button"
                                @click="open(lead)"
                                class="flex w-full items-start gap-3 rounded-xl border p-3 text-left transition-colors duration-150"
                                :class="current?.id === lead.id ? 'border-primary/30 bg-primary/5' : 'border-transparent hover:bg-ivt-paper-2/70'"
                            >
                                <span class="relative flex h-11 w-11 flex-none items-center justify-center rounded-full text-sm font-semibold" :class="needsAttention(lead) ? 'bg-brand text-white' : 'bg-primary/10 text-primary'">
                                    {{ initials(lead.name) }}
                                    <span v-if="needsAttention(lead)" class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-primary ring-2 ring-white"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span class="truncate text-sm text-ivt-ink" :class="needsAttention(lead) ? 'font-semibold' : 'font-medium'">{{ lead.name }}</span>
                                        <span class="flex-none text-[11px] text-ivt-ink-faint">{{ lead.thread?.last_at ?? lead.created_at }}</span>
                                    </span>
                                    <span class="mt-0.5 block truncate text-xs font-semibold text-primary">{{ lead.direct ? 'Trimisă ție · ' : '' }}{{ lead.category }}</span>
                                    <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-ivt-ink-soft">
                                        <span v-if="lead.event_date" class="inline-flex items-center gap-1" :class="isSoon(lead) && 'font-semibold text-warning-700'">
                                            <IconCalendarBlank class="h-3.5 w-3.5" /> {{ lead.event_date }}
                                        </span>
                                        <span v-if="lead.city || lead.county" class="inline-flex min-w-0 items-center gap-1">
                                            <IconMapPin class="h-3.5 w-3.5 flex-none" /> <span class="truncate">{{ lead.city || lead.county }}</span>
                                        </span>
                                    </span>
                                    <span class="mt-1 line-clamp-1 text-xs text-ivt-ink-faint">{{ lead.message }}</span>
                                    <span v-if="statuses(lead).length" class="mt-2 flex flex-wrap gap-1.5">
                                        <span
                                            v-for="status in statuses(lead)"
                                            :key="status.key"
                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="status.class"
                                        >
                                            <component :is="status.icon" class="h-3 w-3" /> {{ status.label }}
                                        </span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="flex-1 px-4 py-10 text-center text-sm text-ivt-ink-soft">
                        {{ search.trim() ? `Nicio cerere pentru „${search.trim()}”.` : 'Nicio cerere în această categorie.' }}
                    </p>
                </Card>

                <!-- Open request -->
                <Card as="section" class="min-h-0 overflow-y-auto" :class="mobileDetail ? 'block' : 'hidden lg:block'">
                    <template v-if="current">
                        <!-- Header -->
                        <header class="border-b border-ivt-line bg-gradient-to-br from-primary/[0.09] via-primary/[0.03] to-transparent p-5 sm:p-7">
                            <button type="button" @click="backToList" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-ivt-ink-soft hover:text-primary lg:hidden">
                                <IconArrowLeft class="h-4 w-4" /> Toate cererile
                            </button>

                            <div class="flex items-center gap-4">
                                <span class="flex h-14 w-14 flex-none items-center justify-center rounded-full bg-brand text-lg font-semibold text-white shadow-sm shadow-primary/25">
                                    {{ initials(current.name) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-display text-xl text-ivt-ink">{{ current.name }}</p>
                                    <p class="text-xs text-ivt-ink-soft">a cerut o ofertă · {{ current.created_at }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-1.5">
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-primary shadow-sm shadow-ivt-ink/5">{{ current.category }}</span>
                                <span v-if="current.direct" class="rounded-full bg-primary px-2.5 py-1 text-xs font-semibold text-white">Trimisă doar ție</span>
                                <span
                                    v-for="status in statuses(current)"
                                    :key="status.key"
                                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="status.class"
                                >
                                    <component :is="status.icon" class="h-3.5 w-3.5" /> {{ status.label }}
                                </span>
                            </div>

                            <Button v-if="offerAction" class="mt-5 w-full sm:w-auto" :href="route('provider.leads.offer.create', current.id)">
                                <IconCurrency class="h-4 w-4" /> {{ offerAction }}
                            </Button>
                        </header>

                        <div class="space-y-7 p-5 sm:p-7">
                            <!-- Event details -->
                            <dl v-if="details(current).length" class="grid grid-cols-2 gap-3 xl:grid-cols-3">
                                <div v-for="item in details(current)" :key="item.label" class="min-w-0 rounded-xl bg-ivt-paper-2/70 p-3.5">
                                    <dt class="flex items-center gap-1.5 text-xs text-ivt-ink-soft">
                                        <component :is="item.icon" class="h-4 w-4 flex-none text-primary" /> <span class="truncate">{{ item.label }}</span>
                                    </dt>
                                    <dd class="mt-1.5 break-words text-sm font-semibold text-ivt-ink">{{ item.value }}</dd>
                                    <dd v-if="item.hint" class="text-xs" :class="isSoon(current) ? 'font-semibold text-warning-700' : 'text-ivt-ink-faint'">{{ item.hint }}</dd>
                                </div>
                            </dl>

                            <!-- Message -->
                            <div v-if="current.message_html || current.preferences.length">
                                <h3 class="text-base font-semibold text-ivt-ink">Ce caută clientul</h3>
                                <div v-if="current.message_html" class="mt-2.5 rounded-2xl rounded-tl-md border border-ivt-line px-5 py-4">
                                    <RichContent :html="current.message_html" class="text-[15px] leading-relaxed text-ivt-ink" />
                                </div>
                                <ul v-if="current.preferences.length" class="mt-3 flex flex-wrap gap-2">
                                    <li v-for="preference in current.preferences" :key="preference" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                        <IconCheck class="h-3.5 w-3.5" /> {{ preference }}
                                    </li>
                                </ul>
                            </div>

                            <!-- Contact -->
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-base font-semibold text-ivt-ink">Răspunde clientului</h3>
                                    <Button v-if="!current.contacted" variant="ghost" size="sm" :loading="markingContacted === current.id" @click="markContacted(current)">
                                        <IconCheckCircle v-if="markingContacted !== current.id" class="h-4 w-4" /> Marchează ca și contactat
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-ivt-ink-soft">{{ current.platform_only ? 'Clientul preferă să fie contactat doar prin mesaje în platformă.' : 'Platforma nu intermediază rezervarea — contactează clientul direct.' }}</p>

                                <div class="mt-3 grid auto-cols-fr grid-flow-col gap-2" role="tablist">
                                    <button
                                        v-for="item in tabs"
                                        :key="item.key"
                                        type="button"
                                        role="tab"
                                        :aria-selected="tab === item.key"
                                        @click="tab = item.key"
                                        class="flex flex-col items-center justify-center gap-1 rounded-xl border px-2 py-2.5 text-xs font-semibold transition-all duration-150 sm:flex-row sm:gap-2 sm:text-sm"
                                        :class="tab === item.key ? 'border-primary bg-primary/5 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40 hover:text-ivt-ink'"
                                    >
                                        <component :is="item.icon" class="h-5 w-5" /> {{ item.label }}
                                    </button>
                                </div>

                                <!-- Call -->
                                <div v-if="tab === 'call'" class="mt-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-ivt-line p-5">
                                    <template v-if="current.phone">
                                        <div>
                                            <p class="text-xs text-ivt-ink-soft">Număr de telefon</p>
                                            <p class="mt-0.5 text-xl font-semibold tabular-nums text-ivt-ink">{{ current.phone }}</p>
                                        </div>
                                        <Button :href="`tel:${current.phone}`" class="w-full sm:w-auto"><IconPhone class="h-4 w-4" /> Sună acum</Button>
                                    </template>
                                    <p v-else class="text-sm text-ivt-ink-soft">Clientul nu a lăsat un număr de telefon. Folosește Email sau Chat.</p>
                                </div>

                                <!-- Email -->
                                <div v-else-if="tab === 'email'" class="mt-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-ivt-line p-5">
                                    <div class="min-w-0">
                                        <p class="text-xs text-ivt-ink-soft">Adresă de email</p>
                                        <p class="mt-0.5 break-all text-lg font-semibold text-ivt-ink">{{ current.email }}</p>
                                    </div>
                                    <Button :href="mailto(current)" class="w-full sm:w-auto"><IconEnvelope class="h-4 w-4" /> Trimite email</Button>
                                </div>

                                <!-- Chat -->
                                <div v-else class="mt-3">
                                    <p v-if="!canChat" class="rounded-2xl border border-ivt-line p-5 text-center text-sm text-ivt-ink-soft">
                                        <template v-if="!current.has_account">Chatul nu e disponibil: cererea nu e legată de un cont de client (contul a fost șters sau cererea e veche). Folosește Apel sau Email.</template>
                                        <template v-else>Chatul are nevoie de un anunț publicat în categoria „{{ current.category }}”, de care să lege conversația. Publică unul și chatul se activează.</template>
                                    </p>

                                    <div v-else class="flex h-[30rem] flex-col overflow-hidden rounded-2xl border border-ivt-line">
                                        <div class="flex items-center gap-2 border-b border-ivt-line px-4 py-2.5 text-xs text-ivt-ink-soft">
                                            <template v-if="thread?.listing">
                                                Conversație despre „<span class="truncate font-medium text-ivt-ink">{{ thread.listing.title }}</span>”
                                            </template>
                                            <template v-else-if="current.message_listings.length > 1">
                                                <label for="chat-listing" class="flex-none">Din partea anunțului</label>
                                                <select id="chat-listing" v-model="chatListingId" class="min-w-0 flex-1 rounded-full border-ivt-line bg-white py-1 pl-3 pr-8 text-xs font-medium text-ivt-ink focus:border-primary focus:ring-primary/20">
                                                    <option v-for="listing in current.message_listings" :key="listing.id" :value="listing.id">{{ listing.title }}</option>
                                                </select>
                                            </template>
                                            <template v-else>
                                                Din partea anunțului „<span class="truncate font-medium text-ivt-ink">{{ current.message_listings[0].title }}</span>”
                                            </template>
                                        </div>

                                        <div class="min-h-0 flex-1">
                                            <ChatThread
                                                v-if="thread"
                                                :messages="thread.messages"
                                                :post-url="thread.conversation_id ? route('provider.messages.store', thread.conversation_id) : route('provider.leads.message', current.id)"
                                                :extra="thread.conversation_id ? {} : { listing_id: chatListingId }"
                                                :reset-key="current.id"
                                                :conversation-id="thread.conversation_id"
                                                :counterpart-last-read-id="thread.counterpart_last_read_id"
                                                :quick-replies="quickReplies"
                                                :placeholder="`Scrie-i lui ${current.name.split(' ')[0]}…`"
                                                empty-text="Nicio conversație încă. Scrie primul mesaj — clientul îl primește în contul lui."
                                            />
                                            <div v-else class="flex h-full items-center justify-center text-sm text-ivt-ink-soft">Se încarcă conversația…</div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </template>
                    <div v-else class="flex h-full min-h-[16rem] flex-col items-center justify-center px-6 text-center">
                        <IconChats class="h-10 w-10 text-primary/30" />
                        <p class="mt-3 text-sm text-ivt-ink-soft">Selectează o cerere din listă.</p>
                    </div>
                </Card>
            </div>
        </div>

    </ProviderLayout>
</template>
