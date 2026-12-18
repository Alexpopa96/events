<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { IconArrowLeft, IconArrowSquareOut, IconArrowsDownUp, IconChats, IconCheck, IconChecks, IconMagnifyingGlass, IconMinus, IconX } from '@/icons';
import ChatThread from '@/Components/Messages/ChatThread.vue';
import ConversationRow from '@/Components/Provider/ConversationRow.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import AppSearch from '@/Components/App/AppSearch.vue';
import { usePolling } from '@/Composables/usePolling';
import { lastPageBeforeInbox, useLastChat } from '@/Composables/useLastChat';

const props = defineProps({
    // 'client' or 'provider' — decides routes, listing links and empty-state copy.
    side: { type: String, required: true },
    conversations: { type: Array, required: true },
    active: { type: Object, default: null },
    listings: { type: Array, default: () => [] },
    listingFilter: { type: Number, default: null },
    // Tailwind height classes, so each layout can size the panes to its own chrome.
    heightClass: { type: String, default: 'h-[70vh] min-h-[30rem]' },
});

const isProvider = computed(() => props.side === 'provider');

const quickReplies = [
    'Sunt disponibil pe data respectivă, hai să stabilim detaliile.',
    'Vă trimit oferta în cel mai scurt timp.',
    'Prețul pornește de la suma afișată în anunț, în funcție de detalii poate varia.',
    'Mulțumesc pentru mesaj! Vă răspund în cel mai scurt timp.',
];
const indexRoute = computed(() => (isProvider.value ? 'provider.messages.index' : 'messages.index'));
const storeRoute = computed(() => (isProvider.value ? 'provider.messages.store' : 'messages.store'));

const openUrl = (conversation) => route(indexRoute.value, { conversation: conversation.id, ...(props.listingFilter ? { listing: props.listingFilter } : {}) });
const listUrl = computed(() => route(indexRoute.value, props.listingFilter ? { listing: props.listingFilter } : {}));

const listingHref = computed(() => {
    if (!props.active) return null;
    if (isProvider.value) return route('provider.listings.edit', props.active.listing.id);
    return props.active.listing.published ? route('listings.show', props.active.listing.slug) : null;
});

const search = ref('');
const onlyUnread = ref(false);
const unreadCount = computed(() => props.conversations.filter((c) => c.unread).length);
const showFilters = ref(false);
const showSort = ref(false);
const sort = ref('recent');
const sortOptions = [
    { value: 'recent', label: 'Cele mai noi' },
    { value: 'unread', label: 'Necitite primele' },
    { value: 'name', label: 'Nume (A–Z)' },
];
const sorters = {
    unread: (a, b) => Number(!!b.unread) - Number(!!a.unread),
    name: (a, b) => a.counterpart.name.localeCompare(b.counterpart.name, 'ro'),
};
const visibleConversations = computed(() => {
    const term = search.value.trim().toLowerCase();
    const found = props.conversations.filter((c) => (!onlyUnread.value || c.unread)
        && (!term || [c.counterpart.name, c.listing.title, c.last_message?.body]
            .some((text) => (text || '').toLowerCase().includes(term))));
    // The server already sends them newest first.
    return sorters[sort.value] ? found.sort(sorters[sort.value]) : found;
});
const pickSort = (value) => {
    sort.value = value;
    showSort.value = false;
};
const pickUnread = (value) => {
    onlyUnread.value = value;
    showFilters.value = false;
};

const filterListing = (event) => {
    const value = event.target.value;
    router.get(route(indexRoute.value), value ? { listing: value } : {}, { preserveScroll: true });
};

const tabs = computed(() => [
    { unread: false, label: 'Toate', count: props.conversations.length },
    { unread: true, label: 'Necitite', count: unreadCount.value },
]);
// Phones: the latest people as a row of avatars, unread ones first.
const recent = computed(() => [...props.conversations].sort((a, b) => Number(!!b.unread) - Number(!!a.unread)).slice(0, 12));
const shortName = (name) => (name || '').split(' ')[0];

// Listing photo for the open thread's header; the list already carries it.
const activeCover = computed(() => props.conversations.find((c) => c.id === props.active?.id)?.listing.cover_url ?? null);

const initials = (name) => (name || '?')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

/* ---------- phones: full-screen chat ---------- */
// Below lg both sides read like a messaging app: an edge-to-edge list, and an open
// thread that covers the whole screen. `appStyle` is the client's gradient look.
const appStyle = computed(() => !isProvider.value);
const compact = ref(false);
// Follows the visible area, so the composer stays above the on-screen keyboard.
const viewport = ref(null);
const keyboardOpen = ref(false);
const fullScreen = computed(() => compact.value && !!props.active);

let media;
// The iOS app announces the keyboard as it starts to move; browsers only tell us once it's there.
let nativeKeyboard = null;
const threadPane = ref(null);
const onNativeKeyboard = async (event) => {
    const moved = event.detail - (nativeKeyboard ?? 0);
    nativeKeyboard = event.detail;
    syncViewport();
    if (!moved || !fullScreen.value) return;
    await nextTick();
    // Only the composer slides, as a transform: animating the pane's height stutters.
    threadPane.value?.querySelector('form')?.animate(
        [{ transform: `translateY(${moved}px)` }, { transform: 'none' }],
        { duration: 250, easing: 'cubic-bezier(0.38, 0.7, 0.125, 1)' },
    );
};
const syncViewport = () => {
    compact.value = media.matches;
    if (nativeKeyboard !== null) {
        keyboardOpen.value = nativeKeyboard > 150;
        viewport.value = { height: `calc(100dvh - ${nativeKeyboard}px)`, top: '0px' };
        return;
    }
    const visible = window.visualViewport;
    keyboardOpen.value = !!visible && window.innerHeight - visible.height > 150;
    viewport.value = visible ? { height: `${visible.height}px`, top: `${visible.offsetTop}px` } : null;
};

// `chat-open` steps the app bar aside (app.css): the thread brings its own header.
const lockPage = (on) => {
    document.body.style.overflow = on ? 'hidden' : '';
    document.body.classList.toggle('chat-open', on);
};
watch(fullScreen, lockPage);

onMounted(() => {
    media = window.matchMedia('(max-width: 1023px)');
    media.addEventListener('change', syncViewport);
    window.addEventListener('native-keyboard', onNativeKeyboard);
    window.visualViewport?.addEventListener('resize', syncViewport);
    window.visualViewport?.addEventListener('scroll', syncViewport);
    syncViewport();
});
onBeforeUnmount(() => {
    media?.removeEventListener('change', syncViewport);
    window.removeEventListener('native-keyboard', onNativeKeyboard);
    window.visualViewport?.removeEventListener('resize', syncViewport);
    window.visualViewport?.removeEventListener('scroll', syncViewport);
    lockPage(false);
});

/* ---------- floating bubble ---------- */
// Remember the client's open chat so other pages can offer a bubble back into it.
const page = usePage();
const { remember, forget } = useLastChat();
const rememberActive = () => {
    if (isProvider.value || !props.active || !page.props.auth.user) return;

    remember({
        userId: page.props.auth.user.id,
        id: props.active.id,
        name: props.active.counterpart.name,
        logoUrl: props.active.counterpart.logo_url ?? null,
    });
};
watch(() => props.active?.id, rememberActive, { immediate: true });

// Shrinks the chat into the floating bubble. Remembered again, in case the bubble was dismissed.
const minimize = () => {
    rememberActive();
    router.visit(lastPageBeforeInbox() ?? route('home'));
};

// Closing drops the bubble and returns to the list; the messages themselves are kept.
const confirmClose = ref(false);
const closeChat = () => {
    confirmClose.value = false;
    forget();
    router.visit(listUrl.value);
};
// The dialog frees page scrolling when it shuts; a chat that stays open takes it back.
watch(confirmClose, (open) => {
    if (!open && fullScreen.value) requestAnimationFrame(() => lockPage(fullScreen.value));
});

/* ---------- fallback refresh ---------- */
// New messages/typing/seen-ticks arrive instantly over the socket (see ChatThread);
// this periodic reload is just a safety net — it also re-marks the open thread as
// read, which is why it's still worth keeping, just far less often than before.
usePolling(() => router.reload({
    only: ['conversations', 'active', 'unreadMessages'],
    preserveScroll: true,
    preserveState: true,
}), 20000);
</script>

<template>
    <div
        class="grid overflow-hidden bg-white"
        :class="[heightClass, isProvider
            ? 'lg:grid-cols-[19rem_1fr] xl:grid-cols-[22rem_1fr] rounded-2xl border border-ivt-line shadow-sm shadow-ivt-ink/5 max-lg:-mx-3 max-lg:-my-4 max-lg:!h-auto max-lg:min-h-[70vh] max-lg:rounded-none max-lg:border-0 max-lg:shadow-none sm:max-lg:-mx-4'
            : 'rounded-[28px] border border-ivt-line shadow-[0_30px_70px_-40px_rgba(11,16,32,0.35)] lg:grid-cols-[22rem_1fr] xl:grid-cols-[25rem_1fr]', appStyle && 'max-lg:overflow-visible max-lg:-mx-4 max-lg:-my-6 max-lg:!h-auto max-lg:!max-h-none max-lg:!min-h-[60vh] max-lg:rounded-none max-lg:border-0 max-lg:bg-transparent max-lg:shadow-none sm:max-lg:-mx-6']"
    >
        <!-- Conversation list -->
        <section
            class="min-h-0 min-w-0 flex-col border-ivt-line"
            :class="[active ? 'hidden lg:flex' : 'flex', 'lg:border-r']"
        >
            <!-- Phones: title, then search, filter and sort, built like a category page. -->
            <template v-if="appStyle">
                <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Mesaje</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">
                        {{ conversations.length === 1 ? 'O conversație' : `${conversations.length} conversații` }}<template v-if="unreadCount"> · {{ unreadCount === 1 ? 'una necitită' : `${unreadCount} necitite` }}</template>
                    </p>
                </header>

                <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                    <AppSearch v-model="search" compact bordered placeholder="Furnizor sau mesaj…" filters :filter-count="(onlyUnread ? 1 : 0) + (listingFilter ? 1 : 0)" @filters="showFilters = true">
                        <button type="button" class="pressable flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent" aria-label="Sortare" aria-haspopup="dialog" @click="showSort = true">
                            <IconArrowsDownUp class="h-6 w-6" />
                        </button>
                    </AppSearch>
                </div>

                <ul v-if="conversations.length > 1 && !search" class="flex gap-3.5 overflow-x-auto px-4 pt-4 [scrollbar-width:none] sm:px-6 lg:hidden [&::-webkit-scrollbar]:hidden" aria-label="Conversații recente">
                    <li v-for="conversation in recent" :key="conversation.id" class="w-16 flex-none">
                        <Link :href="openUrl(conversation)" class="pressable flex flex-col items-center gap-1.5">
                            <span class="relative flex h-16 w-16 items-center justify-center rounded-full p-[3px]" :class="conversation.unread ? 'bg-primary' : 'bg-ivt-line'">
                                <span class="flex h-full w-full items-center justify-center overflow-hidden rounded-full bg-white text-[16px] font-bold text-primary ring-2 ring-white">
                                    <img v-if="conversation.counterpart.logo_url" :src="conversation.counterpart.logo_url" alt="" class="h-full w-full object-cover" />
                                    <template v-else>{{ initials(conversation.counterpart.name) }}</template>
                                </span>
                                <span v-if="conversation.unread" class="absolute -right-0.5 -top-0.5 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-primary px-1 text-[11px] font-bold text-white ring-2 ring-white">{{ conversation.unread > 99 ? '99+' : conversation.unread }}</span>
                            </span>
                            <span class="w-full truncate text-center text-[11.5px] font-medium text-ivt-ink-soft">{{ shortName(conversation.counterpart.name) }}</span>
                        </Link>
                    </li>
                </ul>

                <Modal :show="showFilters" max-width="sm" @close="showFilters = false">
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-3 px-1">
                            <h3 class="text-base font-semibold text-ivt-ink">Filtre</h3>
                            <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft hover:bg-ivt-paper-2" aria-label="Închide" @click="showFilters = false">
                                <IconX class="h-4 w-4" />
                            </button>
                        </div>
                        <ul class="mt-3 space-y-1">
                            <li v-for="tab in tabs" :key="tab.label">
                                <button
                                    type="button"
                                    :aria-pressed="onlyUnread === tab.unread"
                                    class="flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left text-[15px] font-semibold transition-colors"
                                    :class="onlyUnread === tab.unread ? 'bg-primary/10 text-primary' : 'text-ivt-ink hover:bg-ivt-paper-2'"
                                    @click="pickUnread(tab.unread)"
                                >
                                    {{ tab.label }} <span class="tabular-nums opacity-60">{{ tab.count }}</span>
                                </button>
                            </li>
                        </ul>
                        <select
                            v-if="listings.length > 1"
                            :value="listingFilter ?? ''"
                            @change="filterListing"
                            class="mt-3 w-full rounded-xl border border-ivt-line bg-white py-3 pl-4 pr-9 text-[15px] font-semibold text-ivt-ink focus:border-primary focus:ring-2 focus:ring-primary/20"
                            aria-label="Filtrează după anunț"
                        >
                            <option value="">Toate anunțurile</option>
                            <option v-for="listing in listings" :key="listing.id" :value="listing.id">{{ listing.title }}</option>
                        </select>
                    </div>
                </Modal>

                <Modal :show="showSort" max-width="sm" @close="showSort = false">
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-3 px-1">
                            <h3 class="text-base font-semibold text-ivt-ink">Sortare</h3>
                            <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-ivt-ink-soft hover:bg-ivt-paper-2" aria-label="Închide" @click="showSort = false">
                                <IconX class="h-4 w-4" />
                            </button>
                        </div>
                        <ul class="mt-3 space-y-1">
                            <li v-for="option in sortOptions" :key="option.value">
                                <button
                                    type="button"
                                    :aria-pressed="sort === option.value"
                                    class="flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left text-[15px] font-semibold transition-colors"
                                    :class="sort === option.value ? 'bg-primary/10 text-primary' : 'text-ivt-ink hover:bg-ivt-paper-2'"
                                    @click="pickSort(option.value)"
                                >
                                    {{ option.label }}
                                    <IconCheck v-if="sort === option.value" class="h-4 w-4 flex-none" />
                                </button>
                            </li>
                        </ul>
                    </div>
                </Modal>
            </template>

            <div v-if="isProvider && conversations.length" class="space-y-3 border-b border-ivt-line p-3 lg:p-4">
                <label class="group flex items-center gap-2.5 rounded-full bg-ivt-paper-2 px-4 py-2.5 transition-shadow focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/30">
                    <IconMagnifyingGlass class="h-4 w-4 flex-none text-ivt-ink-faint group-focus-within:text-primary" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Caută client, anunț sau mesaj"
                        aria-label="Caută în conversații"
                        class="w-full border-0 bg-transparent p-0 text-sm text-ivt-ink placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0"
                    />
                </label>

                <div class="grid grid-cols-2 gap-1 rounded-full bg-ivt-paper-2 p-1">
                    <button
                        v-for="tab in tabs"
                        :key="tab.label"
                        type="button"
                        class="rounded-full py-1.5 text-[13px] font-semibold transition-colors duration-150"
                        :class="onlyUnread === tab.unread ? 'bg-white text-primary shadow-sm shadow-ivt-ink/10' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                        :aria-pressed="onlyUnread === tab.unread"
                        @click="onlyUnread = tab.unread"
                    >
                        {{ tab.label }} <span class="ml-1 tabular-nums opacity-60">{{ tab.count }}</span>
                    </button>
                </div>

                <select
                    v-if="listings.length > 1"
                    :value="listingFilter ?? ''"
                    @change="filterListing"
                    class="w-full rounded-xl border border-ivt-line bg-white py-2 pl-3 pr-9 text-[13px] font-medium text-ivt-ink focus:border-primary focus:ring-2 focus:ring-primary/20"
                    aria-label="Filtrează după anunț"
                >
                    <option value="">Toate anunțurile</option>
                    <option v-for="listing in listings" :key="listing.id" :value="listing.id">{{ listing.title }}</option>
                </select>
            </div>

            <div v-if="!isProvider && conversations.length" class="space-y-3 border-b border-ivt-line p-4" :class="appStyle && 'max-lg:hidden'">
                <label class="group flex items-center gap-2.5 rounded-full bg-ivt-paper-2 px-4 py-2.5 transition-shadow focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/30">
                    <IconMagnifyingGlass class="h-4 w-4 flex-none text-ivt-ink-faint group-focus-within:text-primary" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Caută furnizor, serviciu sau mesaj"
                        aria-label="Caută în conversații"
                        class="w-full border-0 bg-transparent p-0 text-sm text-ivt-ink placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0"
                    />
                </label>

                <div class="flex gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.label"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-[13px] font-semibold transition-colors duration-150"
                        :class="onlyUnread === tab.unread ? 'bg-primary text-white shadow-md shadow-primary/25' : 'bg-ivt-paper-2 text-ivt-ink-soft hover:text-ivt-ink'"
                        :aria-pressed="onlyUnread === tab.unread"
                        @click="onlyUnread = tab.unread"
                    >
                        {{ tab.label }} <span class="tabular-nums opacity-70">{{ tab.count }}</span>
                    </button>
                </div>

                <select
                    v-if="listings.length > 1"
                    :value="listingFilter ?? ''"
                    @change="filterListing"
                    class="w-full rounded-full border-0 bg-ivt-paper-2 py-2 pl-4 pr-9 text-[13px] font-medium text-ivt-ink focus:ring-2 focus:ring-primary/30"
                    aria-label="Filtrează după anunț"
                >
                    <option value="">Toate anunțurile</option>
                    <option v-for="listing in listings" :key="listing.id" :value="listing.id">{{ listing.title }}</option>
                </select>
            </div>

            <ul v-if="isProvider && visibleConversations.length" class="min-h-0 flex-1 divide-y divide-ivt-line overflow-y-auto [scrollbar-width:thin]">
                <li v-for="conversation in visibleConversations" :key="conversation.id">
                    <ConversationRow
                        :conversation="conversation"
                        :href="openUrl(conversation)"
                        :initials="initials(conversation.counterpart.name)"
                        :selected="active?.id === conversation.id"
                    />
                </li>
            </ul>

            <ul v-else-if="visibleConversations.length" class="min-h-0 flex-1 space-y-1 overflow-y-auto p-2.5 [scrollbar-width:thin] max-lg:mx-3 max-lg:my-4 max-lg:flex-none max-lg:space-y-0 max-lg:divide-y max-lg:divide-ivt-line max-lg:overflow-hidden max-lg:rounded-[28px] max-lg:bg-white max-lg:p-0 max-lg:shadow-ivt-soft max-lg:ring-1 max-lg:ring-ivt-line">
                <li v-for="conversation in visibleConversations" :key="conversation.id">
                    <Link
                        :href="openUrl(conversation)"
                        preserve-scroll
                        class="pressable group relative flex items-start gap-3.5 rounded-[22px] px-3.5 py-3.5 transition-colors duration-150 max-lg:rounded-none max-lg:px-4 max-lg:py-4"
                        :class="[
                            active?.id === conversation.id ? 'lg:bg-primary/[0.09] lg:ring-1 lg:ring-primary/25' : 'lg:hover:bg-ivt-paper-2',
                            conversation.unread && 'max-lg:bg-primary/[0.06] max-lg:before:absolute max-lg:before:inset-y-4 max-lg:before:left-0 max-lg:before:w-1 max-lg:before:rounded-r-full max-lg:before:bg-primary',
                        ]"
                    >
                        <span class="relative flex-none">
                            <span class="flex h-[52px] w-[52px] items-center justify-center overflow-hidden rounded-full bg-brand text-[16px] font-semibold text-white">
                                <img v-if="conversation.counterpart.logo_url" :src="conversation.counterpart.logo_url" alt="" class="h-full w-full object-cover" />
                                <template v-else>{{ initials(conversation.counterpart.name) }}</template>
                            </span>
                            <!-- The service the chat is about, as a small photo on the avatar. -->
                            <img v-if="conversation.listing.cover_url" :src="conversation.listing.cover_url" alt="" class="absolute -bottom-1 -right-1.5 h-6 w-6 rounded-lg object-cover ring-2 ring-white" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2">
                                <span class="truncate text-[15px] text-ivt-ink max-lg:text-[17px]" :class="conversation.unread ? 'font-bold' : 'font-semibold'">{{ conversation.counterpart.name }}</span>
                                <span class="flex-none text-[11.5px] tabular-nums max-lg:text-[13px]" :class="conversation.unread ? 'font-semibold text-primary' : 'text-ivt-ink-faint'">{{ conversation.last_message_at }}</span>
                            </span>
                            <span class="mt-0.5 block truncate text-[12px] font-semibold text-primary/80 max-lg:text-[13px]">{{ conversation.listing.title }}</span>
                            <span class="mt-1 flex items-center gap-2">
                                <span class="line-clamp-1 flex-1 text-[13px] max-lg:text-[15px]" :class="conversation.unread ? 'font-medium text-ivt-ink' : 'text-ivt-ink-faint'">
                                    <template v-if="conversation.last_message?.mine">
                                        <IconChecks v-if="conversation.last_message.seen" class="mr-1 inline h-4 w-4 align-text-bottom text-success-500" aria-label="Citit" role="img" />
                                        <IconCheck v-else class="mr-1 inline h-3.5 w-3.5 align-text-bottom" aria-label="Trimis" role="img" />
                                    </template>{{ conversation.last_message?.body }}
                                </span>
                                <span v-if="conversation.unread" class="flex h-5 min-w-[1.25rem] flex-none items-center justify-center rounded-full bg-primary px-1.5 text-[11px] font-bold text-white">
                                    {{ conversation.unread > 99 ? '99+' : conversation.unread }}
                                </span>
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>

            <div v-else-if="conversations.length" class="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                <p class="text-sm font-semibold text-ivt-ink">{{ onlyUnread && !search ? 'Ești la zi' : 'Niciun rezultat' }}</p>
                <p class="mt-1 text-[13px] text-ivt-ink-faint">{{ onlyUnread && !search ? 'Nu ai mesaje necitite.' : 'Încearcă alt termen de căutare.' }}</p>
            </div>

            <div v-else class="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconChats class="h-6 w-6" stroke-width="1.5" /></span>
                <p class="mt-3 text-sm font-semibold text-ivt-ink">Nicio conversație încă</p>
                <p v-if="isProvider" class="mt-1 text-[13px] text-ivt-ink-faint">Clienții îți pot scrie direct din pagina fiecărui anunț publicat.</p>
                <template v-else>
                    <p class="mt-1 text-[13px] text-ivt-ink-faint">Deschide un anunț și trimite un mesaj furnizorului.</p>
                    <Link :href="route('listings.index')" class="pressable mt-4 rounded-full bg-primary px-5 py-2.5 text-[13px] font-semibold text-white shadow-md shadow-primary/25 transition-transform hover:-translate-y-0.5">Vezi anunțurile</Link>
                </template>
            </div>
        </section>

        <!-- Thread -->
        <section
            ref="threadPane"
            class="min-h-0 min-w-0 flex-col"
            :class="[active ? 'flex' : 'hidden lg:flex', fullScreen && 'fixed inset-x-0 top-0 h-[100dvh] bg-white', fullScreen && (keyboardOpen ? 'z-[45]' : 'z-[35] pb-[var(--tabbar-h)] [&_form]:pb-3')]"
            :style="fullScreen ? viewport : null"
        >
            <template v-if="active">
                <header class="flex items-center gap-3 max-lg:gap-2 border-b border-ivt-line px-4 py-3 lg:px-6 lg:py-4 max-lg:pt-[calc(env(safe-area-inset-top)+0.75rem)]" :class="appStyle && 'max-lg:relative max-lg:z-10 max-lg:rounded-b-[26px] max-lg:border-0 max-lg:bg-gradient-to-br max-lg:from-primary-deep max-lg:via-primary max-lg:to-ivt-blue max-lg:pb-4 max-lg:shadow-glow-primary'">
                    <Link :href="listUrl" preserve-scroll :class="appStyle ? 'bg-white/10 text-white' : 'text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-primary'" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full lg:hidden" aria-label="Înapoi la conversații">
                        <IconArrowLeft class="h-5 w-5" />
                    </Link>
                    <span
                        class="flex h-10 w-10 flex-none items-center justify-center overflow-hidden text-[13px] font-semibold"
                        :class="isProvider ? 'rounded-full bg-primary/10 text-primary' : 'rounded-full bg-brand text-white ring-2 ring-primary/15 lg:h-12 lg:w-12 max-lg:ring-white/30'"
                    >
                        <img v-if="active.counterpart.logo_url" :src="active.counterpart.logo_url" alt="" class="h-full w-full object-cover" />
                        <template v-else>{{ initials(active.counterpart.name) }}</template>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14.5px] font-semibold text-ivt-ink max-lg:text-[18px]" :class="appStyle && 'max-lg:text-white'">{{ active.counterpart.name }}</p>
                        <p class="flex min-w-0 items-center gap-1.5 text-[12px] text-ivt-ink-faint max-lg:text-[13px]" :class="appStyle && 'max-lg:text-white/70'">
                            <img v-if="isProvider && activeCover" :src="activeCover" alt="" class="h-4 w-4 flex-none rounded object-cover" />
                            <span class="truncate">despre <component :is="listingHref ? Link : 'span'" :href="listingHref ?? undefined" class="font-semibold text-primary" :class="appStyle && 'max-lg:text-white max-lg:underline'">{{ active.listing.title }}</component></span>
                        </p>
                    </div>
                    <Link
                        v-if="listingHref"
                        :class="appStyle && 'max-lg:!hidden'"
                        :href="listingHref"
                        class="inline-flex flex-none items-center gap-1.5 rounded-full bg-primary/10 px-4 py-2 text-[12.5px] font-semibold text-primary transition-colors duration-150 hover:bg-primary hover:text-white" aria-label="Vezi anunțul"
                    >
                        <IconArrowSquareOut class="h-3.5 w-3.5" /> <span class="hidden sm:inline">Vezi anunțul</span>
                    </Link>
                    <button v-if="appStyle" type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white/10 text-white lg:hidden" aria-label="Bagă în bară" title="Bagă în bară" @click="minimize">
                        <IconMinus class="h-5 w-5" stroke-width="2.5" />
                    </button>
                    <button v-if="appStyle" type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white/10 text-white lg:hidden" aria-label="Închide chatul" title="Închide chatul" @click="confirmClose = true">
                        <IconX class="h-5 w-5" stroke-width="2.5" />
                    </button>
                </header>

                <div class="min-h-0 flex-1">
                    <ChatThread
                        :messages="active.messages"
                        :post-url="route(storeRoute, active.id)"
                        :reset-key="active.id"
                        :conversation-id="active.id"
                        :counterpart-last-read-id="active.counterpart_last_read_id"
                        :quick-replies="isProvider ? quickReplies : []"
                    />
                </div>
            </template>

            <div v-else class="relative flex flex-1 flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-primary/[0.07] via-white to-primary/[0.03] px-6 text-center">
                <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-primary/10 blur-3xl" />
                <div class="pointer-events-none absolute -bottom-24 -left-16 h-72 w-72 rounded-full bg-primary/10 blur-3xl" />
                <span class="relative flex h-20 w-20 -rotate-6 items-center justify-center rounded-[26px] bg-gradient-to-br from-primary to-primary-bright text-white shadow-xl shadow-primary/30">
                    <IconChats class="h-9 w-9" stroke-width="1.5" />
                </span>
                <p class="relative mt-6 font-display text-[22px] font-bold text-ivt-ink">Mesajele tale</p>
                <p class="relative mt-1.5 max-w-sm text-[14px] leading-relaxed text-ivt-ink-soft">
                    {{ unreadCount
                        ? `Ai ${unreadCount === 1 ? 'o conversație necitită' : `${unreadCount} conversații necitite`}. ${isProvider ? 'Un răspuns rapid îți aduce mai multe rezervări.' : 'Alege-o din listă.'}`
                        : 'Alege o conversație din listă.' }}
                </p>
                <Link v-if="!isProvider" :href="route('listings.index')" class="relative mt-5 rounded-full bg-white px-5 py-2.5 text-[13px] font-semibold text-primary shadow-md shadow-ivt-ink/5 ring-1 ring-primary/20 transition-transform hover:-translate-y-0.5">Descoperă alți furnizori</Link>
            </div>
        </section>

        <ConfirmDialog
            v-model:show="confirmClose"
            title="Închizi chatul?"
            message="Conversația rămâne în lista de mesaje și o poți redeschide oricând."
            confirm-label="Închide"
            variant="default"
            @confirm="closeChat"
        />
    </div>
</template>
