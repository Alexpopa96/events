<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useAppScreen } from '@/Composables/useAppScreen';
import { IconChats, IconX } from '@/icons';
import { useLastChat } from '@/Composables/useLastChat';

const page = usePage();
const { chat, load, forget } = useLastChat();
const { screen } = useAppScreen();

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

const onPointerDown = (event) => {
    dragged = false;
    if (event.button !== 0 || event.target.closest('button')) return;
    const box = event.currentTarget.getBoundingClientRect();
    drag = { startX: event.clientX, startY: event.clientY, offsetX: event.clientX - box.left, offsetY: event.clientY - box.top };
};

const onPointerMove = (event) => {
    if (!drag) return;
    // A few pixels of slack, so a shaky tap still opens the chat.
    if (!dragged && Math.hypot(event.clientX - drag.startX, event.clientY - drag.startY) < 6) return;
    if (!dragged) event.currentTarget.setPointerCapture(event.pointerId);
    dragged = true;
    position.value = clamp({ x: event.clientX - drag.offsetX, y: event.clientY - drag.offsetY });
};

const onPointerUp = () => {
    if (drag && dragged) {
        try {
            window.localStorage.setItem(POSITION_KEY, JSON.stringify(position.value));
        } catch { /* storage unavailable */ }
    }
    drag = null;
};

// Letting go after a drag must not count as a tap on the link underneath.
const onClick = (event) => {
    if (!dragged) return;
    event.preventDefault();
    event.stopPropagation();
    dragged = false;
};

const onResize = () => position.value && (position.value = clamp(position.value));

onMounted(() => {
    load();
    try {
        const saved = JSON.parse(window.localStorage.getItem(POSITION_KEY));
        if (saved) position.value = clamp(saved);
    } catch { /* storage unavailable */ }
    window.addEventListener('resize', onResize);
});
onBeforeUnmount(() => window.removeEventListener('resize', onResize));

const user = computed(() => page.props.auth.user);
const unread = computed(() => page.props.unreadMessages ?? 0);

// Only the client who opened the chat sees it, and never on the inbox itself.
const visible = computed(() => Boolean(
    chat.value
    && user.value
    && chat.value.userId === user.value.id
    && page.props.auth.can?.submitQuoteRequest
    && !route().current('messages.*'),
));

const initials = (name) => (name || '?')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();
</script>

<template>
    <transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-4 scale-90 opacity-0"
        enter-to-class="translate-y-0 scale-100 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="scale-90 opacity-0"
    >
        <div
            v-if="visible"
            :style="position ? { left: `${position.x}px`, top: `${position.y}px`, right: 'auto', bottom: 'auto' } : null"
            @pointerdown="onPointerDown"
            @pointermove="onPointerMove"
            @pointerup="onPointerUp"
            @pointercancel="onPointerUp"
            @click.capture="onClick"
            @dragstart.prevent
            class="group fixed touch-none select-none right-4 z-[51] lg:bottom-6 lg:right-6" :class="screen.immersive ? 'max-lg:bottom-[calc(var(--tabbar-h)+5rem)]' : 'max-lg:bottom-[calc(var(--tabbar-h)+0.5rem)]'">
            <!-- Hover label (desktop) -->
            <span class="pointer-events-none absolute right-full top-1/2 mr-3 hidden -translate-y-1/2 whitespace-nowrap rounded-2xl bg-ivt-ink px-3.5 py-2 text-xs text-white opacity-0 shadow-xl transition-opacity duration-200 group-hover:opacity-100 lg:block">
                <span class="block font-semibold">{{ chat.name }}</span>
                <span class="block text-white/70">Continuă conversația</span>
            </span>

            <Link
                :href="route('messages.index', chat.id)"
                class="relative flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary-bright text-white shadow-xl shadow-primary/30 ring-4 ring-white transition-transform duration-200 hover:scale-105 active:scale-95"
                :aria-label="`Deschide conversația cu ${chat.name}`"
            >
                <img v-if="chat.logoUrl" :src="chat.logoUrl" alt="" class="h-full w-full rounded-full object-cover" />
                <span v-else class="text-base font-semibold">{{ initials(chat.name) }}</span>

                <span class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-white text-primary shadow-md ring-1 ring-ivt-line">
                    <IconChats class="h-3.5 w-3.5" />
                </span>
                <span v-if="unread" class="absolute -left-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-ivt-ink px-1.5 text-[11px] font-semibold text-white ring-2 ring-white">
                    {{ unread > 99 ? '99+' : unread }}
                </span>
            </Link>

            <button
                type="button"
                @click="forget"
                aria-label="Ascunde bula de conversație"
                class="absolute -right-1 -top-3 flex h-6 w-6 items-center justify-center rounded-full bg-white text-ivt-ink-soft opacity-0 shadow-md ring-1 ring-ivt-line transition-opacity duration-150 hover:text-primary focus:opacity-100 group-hover:opacity-100 max-lg:opacity-100"
            >
                <IconX class="h-3.5 w-3.5" />
            </button>
        </div>
    </transition>
</template>
