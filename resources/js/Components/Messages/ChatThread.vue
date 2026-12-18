<script>
// The page and the chat bubble can show the same thread, so the channel is only
// left once the last of them is gone.
const listeners = new Map();
// Unsent text per thread, so closing the bubble doesn't lose it.
const drafts = new Map();
</script>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { IconChats, IconCheck, IconChecks, IconClock, IconPaperPlaneTilt } from '@/icons';

const props = defineProps({
    messages: { type: Array, required: true },
    // Where a new message is POSTed, plus any extra fields the endpoint needs (e.g. listing_id).
    postUrl: { type: String, required: true },
    extra: { type: Object, default: () => ({}) },
    placeholder: { type: String, default: 'Scrie un mesaj…' },
    emptyText: { type: String, default: 'Nicio conversație încă. Scrie primul mesaj.' },
    // Changing this (e.g. the conversation id) clears the draft and jumps to the latest message.
    resetKey: { type: [String, Number], default: null },
    disabled: { type: Boolean, default: false },
    // Enables the live channel (typing + instant delivery + seen ticks). Null until
    // the thread has a real conversation behind it (e.g. before the first message).
    conversationId: { type: [String, Number], default: null },
    // The other side's last-read message id, so "mine" bubbles can show a seen tick.
    counterpartLastReadId: { type: Number, default: 0 },
    // Canned openers (providers only) shown as tappable chips above the composer.
    quickReplies: { type: Array, default: () => [] },
    // Send in the background instead of through an Inertia visit (the chat bubble).
    background: { type: Boolean, default: false },
});

const emit = defineEmits(['sent', 'received']);

const page = usePage();
const myId = computed(() => page.props.auth.user?.id);

const draft = ref(props.background ? drafts.get(props.resetKey) ?? '' : '');
const errorMessage = ref('');
const scroller = ref(null);
const composer = ref(null);

const scrollToBottom = (smooth = false) => nextTick(() => {
    if (scroller.value) scroller.value.scrollTo({ top: scroller.value.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
});

/* ---------- live channel: instant delivery, typing, seen ---------- */
// Messages that arrived over the socket but aren't in `props.messages` yet (the
// parent hasn't re-fetched). Cleared whenever the prop catches up, so this never
// grows into a second source of truth.
const liveMessages = ref([]);
const seenUpTo = ref(props.counterpartLastReadId);
const counterpartTyping = ref(false);
let typingClearTimer = null;
let typingThrottle = 0;
let channel = null;
let handlers = null;

/* ---------- outgoing: shown at once, with a clock until the server has them ---------- */
const outbox = ref([]);
let sending = null;
let nextKey = 0;

const allMessages = computed(() => {
    const seenIds = new Set(props.messages.map((m) => m.id));
    return [
        ...props.messages,
        ...liveMessages.value.filter((m) => !seenIds.has(m.id)),
        ...outbox.value.filter((m) => m.thread === props.resetKey),
    ];
});

// One at a time: a new Inertia visit would cancel the one still in flight.
const flush = () => {
    if (sending) return;
    const message = outbox.value.find((m) => !m.failed);
    if (!message) return;
    sending = message.id;

    if (props.background) {
        post(message);
        return;
    }

    let delivered = false;
    const fail = () => { message.failed = true; };

    router.post(message.url, message.payload, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            delivered = true;
            outbox.value = outbox.value.filter((m) => m.id !== message.id);
        },
        onError: (errors) => { errorMessage.value = errors.body || errors.listing_id || ''; },
        // Returning false keeps Inertia's error overlay away; the clock says it all.
        onHttpException: () => { fail(); return false; },
        onNetworkError: () => { fail(); return false; },
        onFinish: () => {
            if (!delivered) fail();
            sending = null;
            flush();
        },
    });
};

const post = async (message) => {
    try {
        const { data } = await window.axios.post(message.url, message.payload);
        outbox.value = outbox.value.filter((m) => m.id !== message.id);
        if (message.thread === props.resetKey) liveMessages.value.push(data.message);
        emit('sent');
    } catch (error) {
        message.failed = true;
        errorMessage.value = error.response?.data?.errors?.body?.[0] ?? error.response?.data?.message ?? '';
    } finally {
        sending = null;
        flush();
    }
};

const retry = (message) => {
    if (!message.failed) return;
    errorMessage.value = '';
    message.failed = false;
    flush();
};
const retryAll = () => outbox.value.forEach(retry);

const subscribe = (id) => {
    if (!id || !window.Echo) return;

    handlers = {
        sent: (event) => {
            if (event.sender_id === myId.value) return; // my own send already lands via the form response

            liveMessages.value.push({ id: event.id, body: event.body, mine: false, time: event.time, day: event.day });
            counterpartTyping.value = false;
            scrollToBottom(true);
            emit('received');
        },
        read: (event) => {
            seenUpTo.value = Math.max(seenUpTo.value, event.last_read_id);
        },
        typing: () => {
            counterpartTyping.value = true;
            clearTimeout(typingClearTimer);
            typingClearTimer = setTimeout(() => { counterpartTyping.value = false; }, 3000);
        },
    };

    listeners.set(id, (listeners.get(id) ?? 0) + 1);
    channel = window.Echo.private(`conversation.${id}`)
        .listen('.message.sent', handlers.sent)
        .listen('.conversation.read', handlers.read)
        .listenForWhisper('typing', handlers.typing);
};

const unsubscribe = (id) => {
    if (id && channel && window.Echo) {
        channel.stopListening('.message.sent', handlers.sent)
            .stopListening('.conversation.read', handlers.read)
            .stopListeningForWhisper('typing', handlers.typing);
        listeners.set(id, listeners.get(id) - 1);
        if (!listeners.get(id)) window.Echo.leave(`conversation.${id}`);
    }
    channel = null;
    clearTimeout(typingClearTimer);
    counterpartTyping.value = false;
};

watch(() => props.conversationId, (id, previous) => {
    unsubscribe(previous);
    liveMessages.value = [];
    seenUpTo.value = props.counterpartLastReadId;
    subscribe(id);
}, { immediate: true });

watch(() => props.counterpartLastReadId, (value) => { seenUpTo.value = Math.max(seenUpTo.value, value); });

// Once the parent's own messages include everything we received live, drop the overlay.
watch(() => props.messages.length, () => {
    const ids = new Set(props.messages.map((m) => m.id));
    liveMessages.value = liveMessages.value.filter((m) => !ids.has(m.id));
});

onBeforeUnmount(() => unsubscribe(props.conversationId));

const notifyTyping = () => {
    if (!channel || props.disabled) return;
    const now = Date.now();
    if (now - typingThrottle < 2000) return; // at most once every 2s, no point whispering on every keystroke
    typingThrottle = now;
    channel.whisper('typing', {});
};

/* ---------- rendering ---------- */
// Messages grouped by day, so a date pill separates each run.
const groups = computed(() => {
    const out = [];
    for (const message of allMessages.value) {
        const last = out[out.length - 1];
        if (last && last.day === message.day) last.items.push(message);
        else out.push({ day: message.day, items: [message] });
    }
    return out;
});

const isSeen = (message) => message.mine && message.id <= seenUpTo.value;

/* ---------- composer size ---------- */
// Null until the user drags the handle: until then the box grows with the text.
const HEIGHT_KEY = 'events.composerHeight';
const MIN_HEIGHT = 40;
const root = ref(null);
const height = ref(null);
let dragFrom = null;

const maxHeight = () => Math.max(MIN_HEIGHT, Math.round((root.value?.clientHeight ?? 600) * 0.6));
const clampHeight = (value) => Math.min(Math.max(value, MIN_HEIGHT), maxHeight());

const resize = () => nextTick(() => {
    const el = composer.value;
    if (!el) return;
    if (height.value) {
        el.style.height = `${clampHeight(height.value)}px`;
        return;
    }
    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, 140)}px`;
});

const saveHeight = () => {
    try {
        if (height.value) window.localStorage.setItem(HEIGHT_KEY, height.value);
        else window.localStorage.removeItem(HEIGHT_KEY);
    } catch { /* storage unavailable */ }
};
const setHeight = (value) => {
    height.value = value === null ? null : clampHeight(value);
    resize();
};

// Followed on the window, so the drag holds however far the pointer strays from the handle.
const onGripMove = (event) => dragFrom && setHeight(dragFrom.height + dragFrom.y - event.clientY);
const stopDrag = () => {
    window.removeEventListener('pointermove', onGripMove);
    window.removeEventListener('pointerup', onGripUp);
    window.removeEventListener('pointercancel', onGripUp);
};
const onGripUp = () => {
    stopDrag();
    dragFrom = null;
    saveHeight();
};
const onGripDown = (event) => {
    event.preventDefault();
    // The handle sits above the box, so dragging up makes it taller.
    dragFrom = { y: event.clientY, height: composer.value.offsetHeight };
    window.addEventListener('pointermove', onGripMove);
    window.addEventListener('pointerup', onGripUp);
    window.addEventListener('pointercancel', onGripUp);
};
onBeforeUnmount(stopDrag);
const nudgeHeight = (step) => {
    setHeight(composer.value.offsetHeight + step);
    saveHeight();
};
const resetHeight = () => {
    setHeight(null);
    saveHeight();
};

const send = () => {
    const body = draft.value.trim();
    if (props.disabled || !body) return;

    const now = new Date();
    outbox.value.push({
        id: `pending-${++nextKey}`,
        body,
        mine: true,
        pending: true,
        failed: false,
        time: now.toLocaleTimeString('ro-RO', { hour: '2-digit', minute: '2-digit' }),
        // Written like the server's day labels, so it joins today's group.
        day: now.toLocaleDateString('ro-RO', { day: 'numeric', month: 'long', year: 'numeric' }),
        thread: props.resetKey,
        url: props.postUrl,
        payload: { ...props.extra, body },
    });
    errorMessage.value = '';
    draft.value = '';
    resize();
    flush();
};

const useQuickReply = (text) => {
    draft.value = draft.value ? `${draft.value}\n${text}` : text;
    nextTick(() => { composer.value?.focus(); resize(); });
};

const onKeydown = (event) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        send();
    }
};

// The keyboard shortens the list gradually; the latest message stays in view all the way.
let sizeObserver = null;
watch(draft, (value) => props.background && drafts.set(props.resetKey, value));

onMounted(() => {
    try {
        height.value = Number(window.localStorage.getItem(HEIGHT_KEY)) || null;
    } catch { /* storage unavailable */ }
    resize();
    window.addEventListener('online', retryAll);
    scrollToBottom();
    sizeObserver = new ResizeObserver(() => { if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight; });
    sizeObserver.observe(scroller.value);
});
onBeforeUnmount(() => {
    window.removeEventListener('online', retryAll);
    sizeObserver?.disconnect();
});

watch(() => props.resetKey, () => {
    draft.value = '';
    errorMessage.value = '';
    resize();
    scrollToBottom();
});

watch(() => allMessages.value.length, (now, before) => {
    if (now > before) scrollToBottom(true);
});
</script>

<template>
    <div ref="root" class="flex h-full min-h-0 flex-col">
        <div ref="scroller" class="min-h-0 flex-1 space-y-1.5 overflow-y-auto overscroll-contain bg-gradient-to-b from-primary/[0.04] to-primary/[0.02] px-4 py-5 [scrollbar-width:thin]" :class="background ? '' : 'sm:px-6'">
            <div v-if="!allMessages.length" class="flex h-full flex-col items-center justify-center px-6 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white text-primary shadow-lg shadow-primary/10 ring-1 ring-primary/10">
                    <IconChats class="h-7 w-7" />
                </span>
                <p class="mt-3 text-sm text-ivt-ink-soft">{{ emptyText }}</p>
            </div>

            <template v-for="group in groups" :key="group.day">
                <div class="flex justify-center py-3">
                    <span class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-ivt-ink-soft shadow-sm shadow-ivt-ink/5 ring-1 ring-ivt-line">{{ group.day }}</span>
                </div>
                <div v-for="message in group.items" :key="message.id" class="flex" :class="message.mine ? 'justify-end' : 'justify-start'">
                    <div
                        class="max-w-[85%] px-4 py-2.5 sm:max-w-[68%]"
                        :class="message.mine
                            ? 'rounded-3xl rounded-br-lg bg-gradient-to-br from-primary to-primary-bright text-white shadow-md shadow-primary/20'
                            : 'rounded-3xl rounded-bl-lg bg-white text-ivt-ink shadow-sm shadow-ivt-ink/5 ring-1 ring-ivt-line'"
                    >
                        <p class="whitespace-pre-line break-words text-sm leading-relaxed max-sm:text-[17px]">{{ message.body }}</p>
                        <p class="mt-1 flex items-center justify-end gap-1 text-right text-[10px] max-sm:text-[12px]" :class="message.mine ? 'text-white/70' : 'text-ivt-ink-soft/70'">
                            {{ message.time }}
                            <template v-if="message.mine">
                                <IconClock v-if="message.pending" class="h-3 w-3" :aria-label="message.failed ? 'Netrimis' : 'Se trimite'" role="img" />
                                <IconChecks v-else-if="isSeen(message)" class="h-4 w-4 text-success-300" aria-label="Văzut" role="img" />
                                <IconCheck v-else class="h-3.5 w-3.5" aria-label="Trimis" role="img" />
                            </template>
                        </p>
                        <button v-if="message.failed" type="button" class="mt-1 block text-[11px] font-semibold text-white underline max-sm:text-[13px]" @click="retry(message)">
                            Netrimis · Reîncearcă
                        </button>
                    </div>
                </div>
            </template>

            <div v-if="counterpartTyping" class="flex justify-start">
                <div class="flex items-center gap-1 rounded-3xl rounded-bl-lg bg-white px-4 py-3 shadow-sm shadow-ivt-ink/5 ring-1 ring-ivt-line">
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-ivt-ink-soft/50 [animation-delay:-0.2s]" />
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-ivt-ink-soft/50 [animation-delay:-0.1s]" />
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-ivt-ink-soft/50" />
                </div>
            </div>
        </div>

        <form @submit.prevent="send" class="border-t border-ivt-line bg-white p-3 max-lg:border-0 max-lg:shadow-[0_-14px_34px_-24px_rgba(11,16,32,0.45)] lg:!pt-0 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:p-4">
            <button
                type="button"
                class="group hidden h-5 w-full cursor-ns-resize touch-none select-none items-center lg:flex justify-center"
                aria-label="Mărește sau micșorează zona de scriere (săgeți sus/jos)"
                title="Trage pentru a mări sau micșora · dublu clic pentru dimensiunea inițială"
                @pointerdown="onGripDown"
                @dblclick="resetHeight"
                @keydown.up.prevent="nudgeHeight(32)"
                @keydown.down.prevent="nudgeHeight(-32)"
            >
                <span class="h-1.5 w-12 rounded-full bg-primary/30 transition-colors group-hover:bg-primary/60 group-focus-visible:bg-primary" />
            </button>
            <div v-if="quickReplies.length" class="mb-2.5 flex gap-1.5 overflow-x-auto pb-0.5 [scrollbar-width:thin]">
                <button
                    v-for="reply in quickReplies"
                    :key="reply"
                    type="button"
                    :disabled="disabled"
                    @click="useQuickReply(reply)"
                    class="flex-none rounded-full bg-primary/5 px-3 py-1.5 text-xs font-medium text-primary transition-colors duration-150 hover:bg-primary/10 disabled:pointer-events-none disabled:opacity-40"
                >
                    {{ reply }}
                </button>
            </div>
            <p v-if="errorMessage" class="mb-2 px-2 text-xs text-primary">{{ errorMessage }}</p>
            <div class="flex items-end gap-2 rounded-[1.75rem] bg-primary/5 p-1.5 ring-1 ring-primary/10 transition-shadow duration-150 focus-within:bg-white focus-within:ring-2 focus-within:ring-primary">
                <textarea
                    ref="composer"
                    v-model="draft"
                    rows="1"
                    maxlength="2000"
                    :placeholder="placeholder"
                    :disabled="disabled"
                    @keydown="onKeydown"
                    @input="resize(); notifyTyping()"
                    class="min-h-[2.5rem] flex-1 resize-none border-0 bg-transparent px-3.5 py-2.5 text-sm text-ivt-ink placeholder:text-sm placeholder:text-ivt-ink-soft/60 focus:ring-0"
                ></textarea>
                <button
                    type="submit"
                    :disabled="disabled || !draft.trim()"
                    class="flex h-10 w-10 flex-none items-center justify-center rounded-full max-lg:h-11 max-lg:w-11 bg-brand text-white shadow-md shadow-primary/25 transition-all duration-200 hover:brightness-110 hover:shadow-glow-blue active:scale-95 disabled:pointer-events-none disabled:opacity-40"
                    aria-label="Trimite"
                >
                    <IconPaperPlaneTilt class="h-[18px] w-[18px]" />
                </button>
            </div>
            <p class="mt-1.5 hidden px-3 text-[11px] text-ivt-ink-soft/70 sm:block">Enter trimite · Shift+Enter rând nou</p>
        </form>
    </div>
</template>
