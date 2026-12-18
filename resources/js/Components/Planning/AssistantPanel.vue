<script setup>
/* The planning assistant, opened from the header: a chat panel over the current page, with answers arriving as they are written. */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    IconArrowUp, IconCheckCircle, IconMoney, IconSparkle, IconStorefront, IconTrash, IconUsersGroup, IconX,
} from '@/icons';

const props = defineProps({
    open: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const suggestions = [
    { text: 'Ce am de făcut acum?', hint: 'Termenele apropiate', icon: IconCheckCircle },
    { text: 'Cum stau cu bugetul?', hint: 'Cheltuit și rămas', icon: IconMoney },
    { text: 'Câți invitați au confirmat?', hint: 'Răspunsurile primite', icon: IconUsersGroup },
    { text: 'Recomandă-mi un fotograf', hint: 'Liber la data ta', icon: IconStorefront },
];

const chat = ref([]);
const left = ref(0);
const loaded = ref(false);
const draft = ref('');
const busy = ref(false);
const error = ref('');
const confirming = ref(false);
const mounted = ref(false);
const end = ref(null);
const input = ref(null);
const abort = new AbortController();

const canAsk = computed(() => loaded.value && !busy.value && left.value > 0);

const scrollDown = () => nextTick(() => end.value?.scrollIntoView({ block: 'end', behavior: 'smooth' }));

// The conversation is fetched the first time the panel opens, then kept while it is closed.
const load = async () => {
    error.value = '';
    try {
        const { data } = await axios.get(route('planning.assistant'));
        chat.value = data.messages;
        left.value = data.remaining;
        loaded.value = true;
        scrollDown();
    } catch {
        error.value = 'Nu am putut deschide conversația. Închide și încearcă din nou.';
    }
};

onMounted(() => { mounted.value = true; });

const onKey = (event) => event.key === 'Escape' && emit('close');
const lock = (locked) => {
    document.body.style.overflow = locked ? 'hidden' : '';
    window[locked ? 'addEventListener' : 'removeEventListener']('keydown', onKey);
};

watch(() => props.open, (open) => {
    lock(open);
    confirming.value = false;
    if (!open) return;
    if (!loaded.value) load();
    else scrollDown();
});

onBeforeUnmount(() => {
    if (props.open) lock(false);
    abort.abort();
});

// The box grows with the question, up to a few lines.
watch(draft, () => nextTick(() => {
    if (!input.value) return;
    input.value.style.height = 'auto';
    input.value.style.height = `${Math.min(input.value.scrollHeight, 128)}px`;
}));

const xsrf = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '');

const ask = async (question = draft.value) => {
    const message = question.trim();
    if (!message || !canAsk.value) return;

    busy.value = true;
    error.value = '';
    draft.value = '';
    chat.value.push({ id: `q${Date.now()}`, role: 'user', content: message });
    chat.value.push({ id: `a${Date.now()}`, role: 'assistant', content: '', cards: null });
    // Read back through the array, so that changes are reactive.
    const answer = chat.value[chat.value.length - 1];
    scrollDown();

    // A failed question is not kept by the server, so it goes back into the box.
    const fail = (text) => {
        chat.value.splice(-2);
        draft.value = message;
        error.value = text;
    };

    try {
        const response = await fetch(route('planning.assistant.send'), {
            method: 'POST',
            signal: abort.signal,
            headers: { 'Content-Type': 'application/json', Accept: 'text/event-stream, application/json', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify({ message }),
        });

        if (!response.ok) {
            const body = await response.json().catch(() => ({}));
            if (response.status === 429) left.value = body.message?.includes('azi') ? 0 : left.value;
            fail(response.status === 419 ? 'Sesiunea a expirat. Reîncarcă pagina.' : body.message || 'Nu am putut trimite întrebarea.');
            return;
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';
        let finished = false;

        while (true) {
            const { value, done } = await reader.read();
            if (done) break;

            buffer += decoder.decode(value, { stream: true });
            const events = buffer.split('\n\n');
            buffer = events.pop();

            for (const event of events) {
                const name = event.match(/^event: (.*)$/m)?.[1];
                const data = JSON.parse(event.match(/^data: (.*)$/m)?.[1] ?? '{}');

                if (name === 'text') answer.content += data.text;
                if (name === 'done') {
                    answer.cards = data.cards;
                    left.value = data.remaining;
                    finished = true;
                }
                if (name === 'failed') {
                    fail(data.message);
                    finished = true;
                }
            }
            scrollDown();
        }

        if (!finished) fail('Conexiunea s-a întrerupt. Reîncarcă pagina pentru a vedea răspunsul.');
    } catch (exception) {
        if (exception.name !== 'AbortError') fail('Conexiunea s-a întrerupt. Încearcă din nou.');
    } finally {
        busy.value = false;
        scrollDown();
    }
};

// The model is told to write plain text; drop the bold markers it sometimes adds anyway.
const plain = (text) => text.replaceAll('**', '');

const clear = async () => {
    confirming.value = false;
    try {
        await axios.delete(route('planning.assistant.clear'));
        chat.value = [];
    } catch {
        error.value = 'Nu am putut șterge conversația.';
    }
};
</script>

<template>
    <!-- Teleported only in the browser, so the server render and hydration match. -->
    <Teleport to="body" :disabled="!mounted">
        <Transition name="panel">
            <!-- Over the page rather than a page of its own: a bottom sheet on phones, a side drawer on desktop. -->
            <div v-show="open" class="fixed inset-0 z-[55] flex items-end justify-end bg-ivt-ink/40 font-invita text-ivt-ink sm:items-stretch" @click.self="emit('close')">
                <section class="panel-box flex h-[92dvh] w-full flex-col overflow-hidden rounded-t-[32px] bg-ivt-paper shadow-ivt-deep sm:h-full sm:w-[30rem] sm:rounded-l-[32px] sm:rounded-tr-none" role="dialog" aria-modal="true" aria-label="Asistentul tău">
                    <header class="flex items-center gap-3 bg-gradient-to-br from-primary-deep via-primary to-ivt-blue px-4 py-3 text-white">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-white text-primary"><IconSparkle class="h-6 w-6" /></span>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-display text-[18px] font-extrabold leading-tight !text-white">Asistentul tău</h2>
                            <p class="truncate text-[12px] text-white/75">
                                <template v-if="busy">scrie un răspuns…</template>
                                <template v-else-if="loaded">{{ left === 1 ? 'O întrebare rămasă azi' : `${left} întrebări rămase azi` }}</template>
                                <template v-else>se deschide…</template>
                            </p>
                        </div>
                        <template v-if="confirming">
                            <button type="button" class="pressable rounded-full bg-white px-3 py-2 text-[12px] font-bold text-danger-700" @click="clear">Șterge</button>
                            <button type="button" class="pressable rounded-full bg-white/15 px-3 py-2 text-[12px] font-bold" @click="confirming = false">Nu</button>
                        </template>
                        <button v-else-if="chat.length && !busy" type="button" class="pressable flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white/15" aria-label="Șterge conversația" @click="confirming = true">
                            <IconTrash class="h-5 w-5" />
                        </button>
                        <button type="button" class="pressable flex h-10 w-10 flex-none items-center justify-center rounded-full bg-white/15" aria-label="Închide" @click="emit('close')">
                            <IconX class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-4 sm:px-4">
                    <div v-if="loaded && !chat.length" class="mx-auto flex min-h-full max-w-2xl flex-col items-center justify-center text-center">
                        <span class="flex h-20 w-20 items-center justify-center rounded-[28px] bg-brand text-white shadow-glow-primary"><IconSparkle class="h-10 w-10" /></span>
                        <h2 class="mt-5 font-display text-[26px] font-extrabold tracking-tight">Cu ce te ajut?</h2>
                        <p class="mt-1 max-w-sm text-[14px] text-ivt-ink-soft">Mă uit în checklist, buget și lista de invitați și îți spun ce urmează.</p>
                        <ul class="mt-6 grid w-full grid-cols-2 gap-2.5">
                            <li v-for="suggestion in suggestions" :key="suggestion.text">
                                <button type="button" class="pressable flex h-full w-full flex-col items-start gap-3 rounded-3xl bg-white p-4 text-left shadow-ivt-soft disabled:opacity-50" :disabled="!canAsk" @click="ask(suggestion.text)">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary"><component :is="suggestion.icon" class="h-5 w-5" /></span>
                                    <span>
                                        <span class="block text-[14px] font-bold leading-snug">{{ suggestion.text }}</span>
                                        <span class="mt-0.5 block text-[12px] text-ivt-ink-faint">{{ suggestion.hint }}</span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <TransitionGroup v-else tag="ol" name="bubble" class="space-y-4" aria-live="polite">
                        <li v-for="item in chat" :key="item.id" class="flex items-end gap-2" :class="item.role === 'user' ? 'justify-end' : ''">
                            <span v-if="item.role === 'assistant'" class="flex h-8 w-8 flex-none items-center justify-center self-start rounded-xl bg-brand text-white"><IconSparkle class="h-4 w-4" /></span>
                            <div class="flex min-w-0 flex-col" :class="item.role === 'user' ? 'max-w-[82%] items-end' : 'flex-1 items-start'">
                                <p
                                    class="whitespace-pre-line break-words rounded-[22px] px-4 py-3 text-[14.5px] leading-relaxed"
                                    :class="item.role === 'user' ? 'rounded-br-md bg-brand text-white shadow-glow-primary' : 'max-w-full rounded-tl-md bg-white text-ivt-ink shadow-ivt-soft'"
                                >
                                    <template v-if="item.content">{{ plain(item.content) }}</template>
                                    <span v-else class="flex gap-1 py-1.5" aria-label="Se gândește">
                                        <i v-for="dot in 3" :key="dot" class="h-2 w-2 animate-bounce rounded-full bg-primary/50" :style="{ animationDelay: `${dot * 120}ms` }" />
                                    </span>
                                </p>
                                <ul v-if="item.cards?.length" class="mt-2 flex w-full snap-x gap-2.5 overflow-x-auto pb-1 sm:grid sm:grid-cols-2 sm:overflow-visible">
                                    <li v-for="card in item.cards" :key="card.url" class="w-48 flex-none snap-start sm:w-auto">
                                        <Link :href="card.url" class="pressable flex h-full flex-col overflow-hidden rounded-3xl bg-white shadow-ivt-soft">
                                            <img v-if="card.image" :src="card.image" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy" />
                                            <span v-else class="flex aspect-[4/3] w-full items-center justify-center bg-primary/10 text-primary"><IconStorefront class="h-8 w-8" /></span>
                                            <span class="block p-3">
                                                <span class="block truncate text-[13.5px] font-bold">{{ card.title }}</span>
                                                <span class="mt-0.5 line-clamp-2 block text-[12px] text-ivt-ink-faint">{{ card.subtitle }}</span>
                                            </span>
                                        </Link>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </TransitionGroup>
                    <div ref="end" />
                    </div>

                    <footer class="px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-1 sm:px-4">
                    <p v-if="error" class="mb-2 rounded-2xl bg-white p-3 text-[13px] font-medium text-danger-700 shadow-ivt-soft" role="alert">{{ error }}</p>

                    <p v-if="loaded && left < 1 && !busy" class="mb-2 rounded-3xl bg-white p-4 text-center text-[13.5px] font-bold text-primary shadow-ivt-soft">
                        Ai folosit întrebările de azi. Revino mâine; checklist-ul te așteaptă.
                    </p>

                    <ul v-if="canAsk && chat.length" class="mb-2 flex gap-2 overflow-x-auto [scrollbar-width:none]">
                        <li v-for="suggestion in suggestions" :key="suggestion.text" class="flex-none">
                            <button type="button" class="pressable flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white px-3.5 py-2 text-[12.5px] font-bold text-ivt-ink ring-1 ring-ivt-line" @click="ask(suggestion.text)">
                                <component :is="suggestion.icon" class="h-3.5 w-3.5 text-primary" /> {{ suggestion.text }}
                            </button>
                        </li>
                    </ul>

                    <form class="flex items-end gap-2 rounded-[28px] bg-white p-1.5 shadow-ivt-deep ring-1 ring-ivt-line transition focus-within:ring-2 focus-within:ring-primary/40" @submit.prevent="ask()">
                        <textarea
                            ref="input"
                            v-model="draft"
                            rows="1"
                            maxlength="500"
                            :disabled="left < 1"
                            placeholder="Întreabă despre evenimentul tău"
                            aria-label="Întrebarea ta"
                            enterkeyhint="send"
                            class="max-h-32 min-h-[2.75rem] min-w-0 flex-1 resize-none border-0 bg-transparent px-4 py-2.5 text-[16px] leading-6 focus:ring-0"
                            @keydown.enter.exact.prevent="ask()"
                        />
                        <button type="submit" class="pressable flex h-11 w-11 flex-none items-center justify-center rounded-full bg-brand text-white shadow-glow-primary transition-opacity disabled:opacity-30 disabled:shadow-none" :disabled="!canAsk || !draft.trim()" aria-label="Trimite">
                            <IconArrowUp class="h-5 w-5" />
                        </button>
                    </form>
                    <p class="mt-1.5 text-center text-[11px] text-ivt-ink-faint">Răspunsuri generate de AI (Claude). Pot conține greșeli.</p>
                    </footer>
                </section>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.bubble-enter-active {
    transition: opacity 0.25s ease, transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.bubble-enter-from {
    opacity: 0;
    transform: translateY(10px) scale(0.97);
}
.panel-enter-active,
.panel-leave-active {
    transition: opacity 0.25s ease;
}
.panel-enter-active .panel-box,
.panel-leave-active .panel-box {
    transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.panel-enter-from,
.panel-leave-to {
    opacity: 0;
}
.panel-enter-from .panel-box,
.panel-leave-to .panel-box {
    transform: translateY(100%);
}
@media (min-width: 640px) {
    .panel-enter-from .panel-box,
    .panel-leave-to .panel-box {
        transform: translateX(100%);
    }
}
@media (prefers-reduced-motion: reduce) {
    .bubble-enter-active,
    .panel-enter-active .panel-box,
    .panel-leave-active .panel-box {
        transition: none;
    }
}
</style>
