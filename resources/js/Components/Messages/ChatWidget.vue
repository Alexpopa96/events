<script>
import { ref } from 'vue';

// Module-level: every page brings its own layout, and the chat has to stay open across them.
const open = ref(false);
const activeId = ref(null);
const list = ref(null);
const thread = ref(null);
let ownerId = null;
// Null means the default size set by the classes on the window.
const size = ref(null);

/* The bubble can be thrown away; it stays gone until the client opens their messages again. */
const HIDDEN_KEY = 'events.chatBubbleHidden';
// Kept in a cookie too: a web view that is closed abruptly can lose what it just stored.
const readHidden = () => {
    if (document.cookie.split('; ').includes('chat_bubble_hidden=1')) return true;
    try {
        return window.localStorage.getItem(HIDDEN_KEY) === '1';
    } catch {
        return false;
    }
};
const hidden = ref(typeof window !== 'undefined' && readHidden());
const setHidden = (value) => {
    hidden.value = value;
    document.cookie = `chat_bubble_hidden=${value ? 1 : 0}; path=/; max-age=${value ? 31536000 : 0}; SameSite=Lax`;
    try {
        if (value) window.localStorage.setItem(HIDDEN_KEY, '1');
        else window.localStorage.removeItem(HIDDEN_KEY);
    } catch { /* storage unavailable */ }
};
</script>

<script setup>
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ChatThread from '@/Components/Messages/ChatThread.vue';
import { useLastChat } from '@/Composables/useLastChat';
import { usePolling } from '@/Composables/usePolling';
import { useAppScreen } from '@/Composables/useAppScreen';
import { IconArrowLeft, IconArrowSquareOut, IconChats, IconExpand, IconShrink, IconTrash, IconX } from '@/icons';

const page = usePage();
const { chat, load, remember, forget } = useLastChat();
const { screen } = useAppScreen();

const user = computed(() => page.props.auth.user);
const isProvider = computed(() => page.props.auth.isProvider);
const unread = computed(() => page.props.unreadMessages ?? 0);

// The full messages pages already are the chat.
const visible = computed(() => Boolean(
    user.value
    && (isProvider.value || page.props.auth.can?.submitQuoteRequest)
    && !route().current('messages.*')
    && !route().current('provider.messages.*'),
));

const quickReplies = [
    'Sunt disponibil pe data respectivă, hai să stabilim detaliile.',
    'Vă trimit oferta în cel mai scurt timp.',
    'Mulțumesc pentru mesaj! Vă răspund în cel mai scurt timp.',
];

const fullPageUrl = computed(() => route(
    isProvider.value ? 'provider.messages.index' : 'messages.index',
    activeId.value ? { conversation: activeId.value } : {},
));
const postUrl = computed(() => route(isProvider.value ? 'provider.messages.store' : 'messages.store', activeId.value));
const summary = computed(() => list.value?.find((c) => c.id === activeId.value));

/* ---------- data ---------- */
const failed = ref(false);
let request = 0;

const fetchChat = async () => {
    const id = activeId.value;
    const current = ++request;
    try {
        const { data } = await window.axios.get(route('chat.show', id ?? undefined));
        if (current !== request) return; // a newer request has taken over
        list.value = data.conversations;
        thread.value = data.active;
        failed.value = false;
        // Reading a thread here changes the badges elsewhere on the page.
        if (data.unread !== unread.value) router.reload({ only: ['unreadMessages'], preserveScroll: true, preserveState: true });
    } catch (error) {
        if (current !== request) return;
        // The remembered thread is gone or isn't ours: fall back to the list.
        if (id && error.response?.status === 404) showList();
        else failed.value = true;
    }
};

const openThread = (conversation) => {
    activeId.value = conversation.id;
    thread.value = null;
    remember({
        userId: user.value.id,
        id: conversation.id,
        name: conversation.counterpart.name,
        logoUrl: conversation.counterpart.logo_url ?? null,
    });
    fetchChat();
};

const showList = () => {
    activeId.value = null;
    thread.value = null;
    forget();
    fetchChat();
};

const toggle = () => {
    // Below lg the bubble leads into the messages page itself, so a chat looks the same either way.
    if (window.matchMedia('(max-width: 1023px)').matches) {
        open.value = false;
        router.visit(fullPageUrl.value);
        return;
    }
    open.value = !open.value;
    if (open.value) fetchChat();
};

watch(unread, () => open.value && visible.value && fetchChat());
usePolling(fetchChat, 20000, () => open.value && visible.value);

/* ---------- phones: full screen ---------- */
const compact = ref(false);
// Follows the visible area, so the composer stays above the on-screen keyboard.
const viewport = ref(null);
let media;
const syncViewport = () => {
    compact.value = media.matches;
    const area = window.visualViewport;
    viewport.value = media.matches && area ? { height: `${area.height}px`, top: `${area.offsetTop}px` } : null;
};
const lockPage = computed(() => open.value && visible.value && compact.value);
watch(lockPage, (on) => { document.body.style.overflow = on ? 'hidden' : ''; });

/* ---------- window size (not on phones, where it fills the screen) ---------- */
const SIZE_KEY = 'events.chatWindowSize';
const DEFAULT_SIZE = { width: 384, height: 576 };
const LARGE_SIZE = { width: 640, height: 800 };
const panel = ref(null);
let resizing = null;

// The window never outgrows the screen, whatever size was saved on a bigger one.
const panelStyle = computed(() => {
    if (compact.value) return viewport.value;
    if (!size.value) return null;
    return {
        width: `min(${size.value.width}px, calc(100vw - 3rem))`,
        height: `min(${size.value.height}px, calc(100dvh - var(--tabbar-h) - 7rem))`,
    };
});

const saveSize = () => {
    try {
        if (size.value) window.localStorage.setItem(SIZE_KEY, JSON.stringify(size.value));
        else window.localStorage.removeItem(SIZE_KEY);
    } catch { /* storage unavailable */ }
};
const setSize = (width, height) => {
    size.value = {
        width: Math.round(Math.min(Math.max(width, 320), window.innerWidth - 48)),
        height: Math.round(Math.min(Math.max(height, 384), window.innerHeight - 112)),
    };
};

// Anchored bottom right, so pulling the left or top edge outwards makes it bigger.
const onResizeMove = (event) => {
    const { x, y, width, height, horizontal, vertical } = resizing;
    setSize(width + (horizontal ? x - event.clientX : 0), height + (vertical ? y - event.clientY : 0));
};
const stopResize = () => {
    window.removeEventListener('pointermove', onResizeMove);
    window.removeEventListener('pointerup', onResizeEnd);
    window.removeEventListener('pointercancel', onResizeEnd);
};
const onResizeEnd = () => {
    stopResize();
    saveSize();
};
const startResize = (event, horizontal, vertical) => {
    event.preventDefault();
    const box = panel.value.getBoundingClientRect();
    resizing = { x: event.clientX, y: event.clientY, width: box.width, height: box.height, horizontal, vertical };
    window.addEventListener('pointermove', onResizeMove);
    window.addEventListener('pointerup', onResizeEnd);
    window.addEventListener('pointercancel', onResizeEnd);
};
onBeforeUnmount(stopResize);

const enlarged = computed(() => (size.value?.width ?? DEFAULT_SIZE.width) > 500);
const toggleSize = () => {
    size.value = enlarged.value ? null : { ...LARGE_SIZE };
    saveSize();
};

const onEscape = (event) => event.key === 'Escape' && (open.value = false);

/* ---------- dragging ---------- */
// Null until the bubble is first moved: the classes on it decide where it sits.
const POSITION_KEY = 'events.chatBubblePosition';
const SIZE = 56;
const position = ref(null);
let drag = null;
let dragged = false;

// Stays on screen, and above the tab bar below lg.
const clamp = ({ x, y }) => {
    const bottom = window.innerWidth < 1024 ? 96 : 8;
    return {
        x: Math.min(Math.max(x, 8), window.innerWidth - SIZE - 8),
        y: Math.min(Math.max(y, 8), window.innerHeight - SIZE - bottom),
    };
};

/* Holding or moving the bubble brings up a bin at the bottom of the screen. */
const HOLD_MS = 400;
const dragging = ref(false);
const overBin = ref(false);
const bin = ref(null);
let holdTimer = null;

const startDrag = (element, pointerId) => {
    clearTimeout(holdTimer);
    dragged = true;
    dragging.value = true;
    element.setPointerCapture(pointerId);
    if (!position.value) {
        const box = element.getBoundingClientRect();
        drag.before = null;
        position.value = { x: box.left, y: box.top };
    }
};

const onPointerDown = (event) => {
    dragged = false;
    if (event.button !== 0) return;
    const element = event.currentTarget;
    const { pointerId } = event;
    const box = element.getBoundingClientRect();
    drag = { startX: event.clientX, startY: event.clientY, offsetX: event.clientX - box.left, offsetY: event.clientY - box.top, before: position.value };
    holdTimer = setTimeout(() => drag && startDrag(element, pointerId), HOLD_MS);
};

const onPointerMove = (event) => {
    if (!drag) return;
    // A few pixels of slack, so a shaky tap still opens the chat.
    if (!dragging.value) {
        if (Math.hypot(event.clientX - drag.startX, event.clientY - drag.startY) < 6) return;
        startDrag(event.currentTarget, event.pointerId);
    }
    const target = bin.value?.getBoundingClientRect();
    overBin.value = Boolean(target) && Math.hypot(event.clientX - (target.left + target.width / 2), event.clientY - (target.top + target.height / 2)) < 72;
    // Free to go to the very bottom while held; it is put back above the tab bar on release.
    position.value = { x: event.clientX - drag.offsetX, y: event.clientY - drag.offsetY };
};

const endDrag = (cancelled) => {
    clearTimeout(holdTimer);
    if (drag && dragging.value) {
        if (overBin.value && !cancelled) {
            position.value = drag.before;
            open.value = false;
            setHidden(true);
        } else {
            position.value = clamp(position.value ?? drag.before ?? { x: window.innerWidth, y: window.innerHeight });
            try {
                window.localStorage.setItem(POSITION_KEY, JSON.stringify(position.value));
            } catch { /* storage unavailable */ }
        }
    }
    drag = null;
    dragging.value = false;
    overBin.value = false;
};
const onPointerUp = () => endDrag(false);
const onPointerCancel = () => endDrag(true);
onBeforeUnmount(() => clearTimeout(holdTimer));

// Letting go after a drag must not count as a tap on the link underneath.
const onClick = (event) => {
    if (!dragged) return;
    event.preventDefault();
    event.stopPropagation();
    dragged = false;
};

// Opening a conversation brings a binned bubble back; looking at the list does not.
watch(
    () => (route().current('messages.*') || route().current('provider.messages.*')) && page.props.active?.id,
    (id) => id && setHidden(false),
    { immediate: true },
);

const onResize = () => position.value && (position.value = clamp(position.value));

onMounted(() => {
    // Someone else signed in on this tab: nothing of the previous chat carries over.
    if (ownerId !== user.value?.id) {
        ownerId = user.value?.id ?? null;
        open.value = false;
        activeId.value = null;
        list.value = null;
        thread.value = null;
    }

    load();
    // A chat minimised from the messages page reopens where it was left.
    if (chat.value && chat.value.userId === user.value?.id) activeId.value = chat.value.id;

    try {
        const saved = JSON.parse(window.localStorage.getItem(POSITION_KEY));
        if (saved) position.value = clamp(saved);
    } catch { /* storage unavailable */ }

    try {
        size.value = JSON.parse(window.localStorage.getItem(SIZE_KEY));
    } catch { /* storage unavailable */ }

    media = window.matchMedia('(max-width: 639px)');
    media.addEventListener('change', syncViewport);
    window.visualViewport?.addEventListener('resize', syncViewport);
    window.visualViewport?.addEventListener('scroll', syncViewport);
    window.addEventListener('resize', onResize);
    window.addEventListener('keydown', onEscape);
    syncViewport();

    if (open.value && visible.value) fetchChat();
});
onBeforeUnmount(() => {
    media?.removeEventListener('change', syncViewport);
    window.visualViewport?.removeEventListener('resize', syncViewport);
    window.visualViewport?.removeEventListener('scroll', syncViewport);
    window.removeEventListener('resize', onResize);
    window.removeEventListener('keydown', onEscape);
    if (lockPage.value) document.body.style.overflow = '';
});

const initials = (name) => (name || '?')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();
</script>

<template>
    <template v-if="visible">
        <!-- Window: full screen on phones, a card above the bubble otherwise. -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-4 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-y-4 opacity-0"
        >
            <section
                v-if="open"
                ref="panel"
                role="dialog"
                aria-label="Chat"
                :style="panelStyle"
                class="fixed z-[60] flex flex-col overflow-hidden bg-white text-ivt-ink max-sm:inset-x-0 max-sm:top-0 max-sm:h-[100dvh] sm:bottom-[calc(var(--tabbar-h)+5.5rem)] sm:right-6 sm:h-[min(36rem,calc(100dvh-var(--tabbar-h)-7rem))] sm:w-[24rem] sm:rounded-3xl sm:border sm:border-ivt-line sm:shadow-[0_24px_60px_-16px_rgba(11,16,32,0.35)]"
            >
                <!-- Resize: left edge, top edge and the corner between them. -->
                <div class="absolute inset-y-0 left-0 z-10 w-2 cursor-ew-resize touch-none max-sm:hidden" @pointerdown="startResize($event, true, false)" />
                <div class="absolute inset-x-0 top-0 z-10 h-2 cursor-ns-resize touch-none max-sm:hidden" @pointerdown="startResize($event, false, true)" />
                <div class="absolute left-0 top-0 z-20 h-5 w-5 cursor-nwse-resize touch-none max-sm:hidden" title="Trage pentru a redimensiona" @pointerdown="startResize($event, true, true)">
                    <span class="absolute left-1.5 top-1.5 h-2.5 w-2.5 rounded-tl-md border-l-2 border-t-2 border-white/70" />
                </div>

                <header class="flex items-center gap-2.5 bg-gradient-to-br from-primary to-primary-bright px-3 py-3 text-white max-sm:pt-[calc(env(safe-area-inset-top)+0.75rem)]">
                    <button v-if="activeId" type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full hover:bg-white/15" aria-label="Înapoi la conversații" @click="showList">
                        <IconArrowLeft class="h-5 w-5" />
                    </button>
                    <div class="min-w-0 flex-1" :class="activeId || 'pl-2'">
                        <p class="truncate text-[15px] font-semibold">{{ activeId ? (thread?.counterpart.name ?? summary?.counterpart.name ?? chat?.name) : 'Mesaje' }}</p>
                        <p v-if="activeId && (thread || summary)" class="truncate text-[12px] text-white/70">despre {{ (thread ?? summary).listing.title }}</p>
                    </div>
                    <Link :href="fullPageUrl" class="flex h-9 w-9 flex-none items-center justify-center rounded-full hover:bg-white/15" aria-label="Deschide în pagina de mesaje" title="Deschide în pagina de mesaje" @click="open = false">
                        <IconArrowSquareOut class="h-[18px] w-[18px]" />
                    </Link>
                    <button
                        type="button"
                        class="flex h-9 w-9 flex-none items-center justify-center rounded-full hover:bg-white/15 max-sm:hidden"
                        :aria-label="enlarged ? 'Micșorează fereastra' : 'Mărește fereastra'"
                        :title="enlarged ? 'Micșorează fereastra' : 'Mărește fereastra'"
                        @click="toggleSize"
                    >
                        <component :is="enlarged ? IconShrink : IconExpand" class="h-[18px] w-[18px]" />
                    </button>
                    <button type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full hover:bg-white/15" aria-label="Închide chatul" title="Închide chatul" @click="open = false">
                        <IconX class="h-5 w-5" />
                    </button>
                </header>

                <div v-if="activeId && thread" class="min-h-0 flex-1">
                    <ChatThread
                        :key="thread.id"
                        background
                        :messages="thread.messages"
                        :post-url="postUrl"
                        :reset-key="thread.id"
                        :conversation-id="thread.id"
                        :counterpart-last-read-id="thread.counterpart_last_read_id"
                        :quick-replies="isProvider ? quickReplies : []"
                        @sent="fetchChat"
                        @received="fetchChat"
                    />
                </div>

                <p v-else-if="failed" class="flex flex-1 flex-col items-center justify-center gap-2 px-6 text-center text-sm text-ivt-ink-soft">
                    Nu am putut încărca mesajele.
                    <button type="button" class="font-semibold text-primary" @click="fetchChat">Reîncearcă</button>
                </p>

                <p v-else-if="activeId || !list" class="flex flex-1 items-center justify-center text-sm text-ivt-ink-soft">Se încarcă…</p>

                <ul v-else-if="list.length" class="min-h-0 flex-1 divide-y divide-ivt-line overflow-y-auto overscroll-contain">
                    <li v-for="conversation in list" :key="conversation.id">
                        <button type="button" class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-primary/5" @click="openThread(conversation)">
                            <span class="flex h-11 w-11 flex-none items-center justify-center overflow-hidden rounded-full bg-primary/10 text-[13px] font-semibold text-primary">
                                <img v-if="conversation.counterpart.logo_url" :src="conversation.counterpart.logo_url" alt="" class="h-full w-full object-cover" />
                                <template v-else>{{ initials(conversation.counterpart.name) }}</template>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-2">
                                    <span class="truncate text-sm" :class="conversation.unread ? 'font-bold' : 'font-semibold'">{{ conversation.counterpart.name }}</span>
                                    <span class="flex-none text-[11px] text-ivt-ink-faint">{{ conversation.last_message_at }}</span>
                                </span>
                                <span class="block truncate text-[11px] font-semibold text-primary/80">{{ conversation.listing.title }}</span>
                                <span class="block truncate text-[12.5px]" :class="conversation.unread ? 'font-medium text-ivt-ink' : 'text-ivt-ink-faint'">{{ conversation.last_message?.body }}</span>
                            </span>
                            <span v-if="conversation.unread" class="flex h-5 min-w-[1.25rem] flex-none items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-white">
                                {{ conversation.unread > 99 ? '99+' : conversation.unread }}
                            </span>
                        </button>
                    </li>
                </ul>

                <div v-else class="flex flex-1 flex-col items-center justify-center px-8 text-center">
                    <IconChats class="h-8 w-8 text-primary" />
                    <p class="mt-3 text-sm font-semibold">Nicio conversație încă</p>
                    <p class="mt-1 text-[13px] text-ivt-ink-faint">
                        {{ isProvider ? 'Clienții îți pot scrie direct din pagina fiecărui anunț publicat.' : 'Deschide un anunț și trimite un mesaj furnizorului.' }}
                    </p>
                </div>
            </section>
        </transition>

        <!-- Where the bubble is dropped to get rid of it. -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-8 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-y-8 opacity-0"
        >
            <div v-if="dragging" class="pointer-events-none fixed inset-x-0 bottom-0 z-[50] flex h-40 items-end justify-center bg-gradient-to-t from-ivt-ink/60 to-transparent pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                <span ref="bin" class="flex h-16 w-16 items-center justify-center rounded-full ring-2 ring-white transition-all duration-200" :class="overBin ? 'scale-125 bg-danger-600 text-white' : 'bg-white text-ivt-ink'" aria-label="Trage aici ca să închizi bula de chat">
                    <IconTrash class="h-7 w-7" />
                </span>
            </div>
        </transition>

        <div
            v-if="!hidden"
            :style="position ? { left: `${position.x}px`, top: `${position.y}px`, right: 'auto', bottom: 'auto' } : null"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerCancel"
            @contextmenu.prevent
            @click.capture="onClick"
            @dragstart.prevent
            class="fixed right-4 z-[51] touch-none select-none [-webkit-touch-callout:none] lg:bottom-6 lg:right-6"
            :class="[screen.immersive && !isProvider ? 'max-lg:bottom-[calc(var(--tabbar-h)+5rem)]' : 'max-lg:bottom-[calc(var(--tabbar-h)+0.5rem)]', open && 'max-sm:hidden']"
        >
            <button
                type="button"
                class="relative flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary-bright text-white shadow-xl shadow-primary/30 ring-4 ring-white transition-transform duration-200 hover:scale-105 active:scale-95"
                :aria-label="open ? 'Închide chatul' : 'Deschide chatul'"
                :aria-expanded="open"
                @click="toggle"
            >
                <IconX v-if="open" class="h-6 w-6" />
                <IconChats v-else class="h-6 w-6" />
                <span v-if="unread && !open" class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-ivt-ink px-1.5 text-[11px] font-semibold text-white ring-2 ring-white">
                    {{ unread > 99 ? '99+' : unread }}
                </span>
            </button>
        </div>
    </template>
</template>
