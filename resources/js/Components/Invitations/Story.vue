<script setup>
/* The animated invitation: a sealed envelope, then one page per subject, turned by swipe, arrows or
   keyboard. The default slot is the answer form, shown on the last page. */
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { mapLinks, placeLabel } from '@/Components/Invitations/fields';
import Ornaments from '@/Components/Invitations/Ornaments.vue';
import { IconArrowRight, IconCalendarDays, IconHeart, IconMapPin } from '@/icons';

const props = defineProps({
    design: { type: Object, required: true },
    data: { type: Object, required: true },
    guestName: { type: String, default: '' },
    watermark: { type: Boolean, default: false },
    startAtEnd: { type: Boolean, default: false },
});

const vars = computed(() => ({
    '--inv-bg': props.design.colors.background,
    '--inv-ink': props.design.colors.ink,
    '--inv-accent': props.design.colors.accent,
    '--inv-font': `'${props.design.font}'`,
}));
const fontHref = computed(() => `https://fonts.googleapis.com/css2?family=${props.design.font.replaceAll(' ', '+')}&display=swap`);

// Each place gets a page of its own; an invitation from the short editor has just one.
const places = computed(() => {
    if (props.data.locations?.length) return props.data.locations;
    if (!props.data.venue && !props.data.address) return [];

    return [{ kind: '', name: props.data.venue, address: props.data.address, time: '' }];
});

// A page without anything to say is left out.
const pages = computed(() => [
    'cover',
    'names',
    props.data.message && 'message',
    props.data.date && 'date',
    ...places.value.map((_, i) => `place-${i}`),
    'answer',
].filter(Boolean));

const index = ref(props.startAtEnd ? pages.value.length - 1 : 0);
// The words may change under a preview, leaving fewer pages.
const current = computed(() => Math.min(index.value, pages.value.length - 1));
const page = computed(() => pages.value[current.value]);
const spot = computed(() => (page.value.startsWith('place-') ? places.value[Number(page.value.slice(6))] : null));
const direction = ref('forward');

const go = (to) => {
    const next = Math.min(pages.value.length - 1, Math.max(0, to));
    if (next === current.value) return;
    direction.value = next > current.value ? 'forward' : 'back';
    index.value = next;
};

const opening = ref(false);
let opened;
const open = () => {
    if (opening.value) return;
    opening.value = true;
    // The seal breaks, the flap lifts and the letter comes out before the page turns.
    opened = setTimeout(() => { go(1); opening.value = false; }, 1500);
};

// Typing and pressing buttons must not turn the page.
const busy = (event) => event.target.closest('input, textarea, button, a, select');
let start = null;
const touchStart = (event) => { start = busy(event) ? null : { x: event.changedTouches[0].clientX, y: event.changedTouches[0].clientY }; };
const touchEnd = (event) => {
    if (!start) return;
    const x = event.changedTouches[0].clientX - start.x;
    const y = event.changedTouches[0].clientY - start.y;
    start = null;
    if (Math.abs(x) < 50 || Math.abs(x) < Math.abs(y)) return;
    if (page.value === 'cover') return x < 0 ? open() : undefined;
    go(current.value + (x < 0 ? 1 : -1));
};
const keydown = (event) => {
    if (busy(event)) return;
    if (event.key === 'ArrowRight') page.value === 'cover' ? open() : go(current.value + 1);
    if (event.key === 'ArrowLeft') go(current.value - 1);
};

const day = computed(() => {
    if (!props.data.date) return null;
    // Read as local time, so the day never shifts with the timezone.
    const date = new Date(`${props.data.date}T00:00`);

    return {
        number: date.getDate(),
        month: date.toLocaleDateString('ro-RO', { month: 'long' }),
        weekday: date.toLocaleDateString('ro-RO', { weekday: 'long' }),
        year: date.getFullYear(),
    };
});

// Null on the server and after the event has started.
const now = ref(null);
let clock;
const countdown = computed(() => {
    if (!now.value || !props.data.date) return null;
    const left = new Date(`${props.data.date}T${props.data.time || '00:00'}`).getTime() - now.value;
    if (left <= 0) return null;

    return [
        { label: 'zile', value: Math.floor(left / 86400000) },
        { label: 'ore', value: Math.floor(left / 3600000) % 24 },
        { label: 'minute', value: Math.floor(left / 60000) % 60 },
        { label: 'secunde', value: Math.floor(left / 1000) % 60 },
    ];
});

const links = computed(() => mapLinks(spot.value));
// The calendar points to the main place.
const place = computed(() => [props.data.venue, props.data.address].filter(Boolean).join(', '));

// An all-day entry when no hour was given, otherwise six hours from the start.
const calendar = computed(() => {
    const { date, time, title } = props.data;
    if (!date) return null;
    const stamp = (value) => `${value.getFullYear()}${String(value.getMonth() + 1).padStart(2, '0')}${String(value.getDate()).padStart(2, '0')}T${String(value.getHours()).padStart(2, '0')}${String(value.getMinutes()).padStart(2, '0')}00`;
    const from = new Date(`${date}T${time || '00:00'}`);
    const to = new Date(from.getTime() + (time ? 6 : 24) * 3600000);
    const dates = time ? `${stamp(from)}/${stamp(to)}` : `${stamp(from).slice(0, 8)}/${stamp(to).slice(0, 8)}`;

    return `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${dates}&location=${encodeURIComponent(place.value)}`;
});

// Small shapes drifting behind the pages, at fixed places so they never jump.
const drifting = Array.from({ length: 16 }, (_, i) => ({
    left: `${(i * 61) % 100}%`,
    width: `${7 + (i % 4) * 4}px`,
    height: `${7 + (i % 4) * 4}px`,
    animationDuration: `${9 + (i % 5) * 2}s`,
    animationDelay: `-${(i * 17) % 13}s`,
}));

onMounted(() => {
    now.value = Date.now();
    clock = setInterval(() => { now.value = Date.now(); }, 1000);
    window.addEventListener('keydown', keydown);
});
onUnmounted(() => {
    clearInterval(clock);
    clearTimeout(opened);
    window.removeEventListener('keydown', keydown);
});

const action = 'pressable flex items-center justify-center gap-2 rounded-full border border-[var(--inv-accent)] px-5 py-3 text-[14px] font-bold';
const arrow = 'pressable flex h-12 w-12 items-center justify-center rounded-full bg-[var(--inv-accent)] text-[var(--inv-bg)] disabled:opacity-0';
</script>

<template>
    <Head>
        <link :key="design.font" rel="stylesheet" :href="fontHref" />
    </Head>

    <div class="story fixed inset-0 overflow-hidden font-invita" :style="vars" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
        <div class="pointer-events-none absolute inset-0" :class="`drift-${design.theme}`" aria-hidden="true">
            <span v-for="(shape, i) in drifting" :key="i" class="shape" :style="shape" />
        </div>

        <div class="relative mx-auto h-full max-w-md">
            <Ornaments :theme="design.theme" />

            <Transition :name="direction">
                <section :key="page" class="page absolute inset-0 overflow-y-auto" aria-live="polite">
                    <div class="stagger flex min-h-full flex-col items-center justify-center gap-5 px-10 pb-28 pt-14 text-center">
                        <template v-if="page === 'cover'">
                            <p v-if="guestName" class="text-[18px] font-bold">Dragă {{ guestName }},</p>
                            <p class="text-[12px] font-bold uppercase tracking-[0.3em] opacity-70">Ai o invitație</p>
                            <button type="button" class="envelope" :class="opening && 'is-open'" aria-label="Deschide invitația" @click="open">
                                <span class="back" />
                                <span class="letter"><span class="script text-[26px] leading-tight">{{ data.title }}</span></span>
                                <span class="front" />
                                <span class="flap" />
                                <span class="seal"><IconHeart class="h-6 w-6" /></span>
                            </button>
                            <button type="button" class="hint text-[14px] font-bold" @click="open">Atinge pentru a deschide</button>
                        </template>

                        <template v-else-if="page === 'names'">
                            <img v-if="data.photo_url" :src="data.photo_url" alt="" class="h-48 w-48 rounded-full border-4 border-[var(--inv-accent)] object-cover" />
                            <img v-else-if="design.image_url" :src="design.image_url" alt="" class="max-h-48 max-w-full rounded-2xl object-contain" />
                            <h1 class="script max-w-full text-balance break-words text-[56px] leading-[1.15]">{{ data.title }}</h1>
                            <span class="line" />
                            <p v-if="data.hosts" class="max-w-full whitespace-pre-line break-words text-[17px] font-medium leading-relaxed">{{ data.hosts }}</p>
                            <p v-if="data.godparents" class="max-w-full whitespace-pre-line break-words text-[17px] font-medium leading-relaxed">{{ data.godparents }}</p>
                        </template>

                        <template v-else-if="page === 'message'">
                            <IconHeart class="h-9 w-9 text-[var(--inv-accent)]" />
                            <p class="max-w-full whitespace-pre-line break-words text-[21px] leading-relaxed">{{ data.message }}</p>
                        </template>

                        <template v-else-if="page === 'date'">
                            <p class="text-[13px] font-bold uppercase tracking-[0.3em] opacity-70">{{ day.weekday }}</p>
                            <p class="script text-[120px] leading-none text-[var(--inv-accent)]">{{ day.number }}</p>
                            <p class="text-[24px] font-bold capitalize">{{ day.month }} {{ day.year }}</p>
                            <p v-if="data.time" class="text-[18px]">ora {{ data.time }}</p>
                            <div v-if="countdown" class="grid w-full grid-cols-4 gap-2">
                                <div v-for="part in countdown" :key="part.label" class="rounded-2xl border border-[var(--inv-accent)] py-3">
                                    <p class="text-[22px] font-extrabold tabular-nums">{{ part.value }}</p>
                                    <p class="text-[10px] font-bold uppercase tracking-wide opacity-70">{{ part.label }}</p>
                                </div>
                            </div>
                            <a :href="calendar" target="_blank" rel="noopener" :class="action"><IconCalendarDays class="h-4 w-4" /> Adaugă în calendar</a>
                        </template>

                        <template v-else-if="spot">
                            <span class="pin flex h-20 w-20 items-center justify-center rounded-full bg-[var(--inv-accent)] text-[var(--inv-bg)]"><IconMapPin class="h-10 w-10" /></span>
                            <p class="text-[13px] font-bold uppercase tracking-[0.3em] opacity-70">{{ placeLabel(spot.kind, design.event_type) }}</p>
                            <p class="script max-w-full break-words text-[40px] leading-tight">{{ spot.name || spot.address || 'Vezi pe hartă' }}</p>
                            <p v-if="spot.time" class="text-[22px] font-bold text-[var(--inv-accent)]">ora {{ spot.time }}</p>
                            <p v-if="spot.name && spot.address" class="max-w-full break-words text-[16px]">{{ spot.address }}</p>
                            <div class="grid w-full grid-cols-2 gap-2">
                                <a :href="links.google" target="_blank" rel="noopener" :class="action">Hartă</a>
                                <a :href="links.waze" target="_blank" rel="noopener" :class="action">Waze</a>
                            </div>
                        </template>

                        <div v-else class="w-full text-ivt-ink">
                            <slot />
                        </div>
                    </div>
                </section>
            </Transition>

            <nav v-if="page !== 'cover'" class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-3 px-6 pb-[max(1.25rem,env(safe-area-inset-bottom))]" aria-label="Paginile invitației">
                <button type="button" :class="arrow" aria-label="Pagina anterioară" @click="go(current - 1)"><IconArrowRight class="h-5 w-5 rotate-180" /></button>
                <span class="flex items-center gap-2">
                    <button v-for="(name, i) in pages" :key="name" type="button" class="h-2.5 rounded-full bg-[var(--inv-accent)] transition-all duration-500" :class="i === current ? 'w-7' : 'w-2.5 opacity-40'" :aria-label="`Pagina ${i + 1}`" :aria-current="i === current ? 'page' : undefined" @click="go(i)" />
                </span>
                <button type="button" :class="arrow" :disabled="current === pages.length - 1" aria-label="Pagina următoare" @click="go(current + 1)"><IconArrowRight class="h-5 w-5" /></button>
            </nav>
        </div>

        <span v-if="watermark" class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-[24deg] whitespace-nowrap rounded-full border-2 border-current px-6 py-2 text-[26px] font-extrabold uppercase tracking-[0.2em] opacity-[0.15]" aria-hidden="true">Previzualizare</span>
    </div>
</template>

<style scoped>
.story {
    background: var(--inv-bg);
    color: var(--inv-ink);
}

.story h1 {
    color: var(--inv-ink) !important;
}

.script {
    font-family: var(--inv-font), serif;
}

.line {
    height: 1px;
    width: 6rem;
    background: var(--inv-accent);
}

/* Envelope */
.envelope {
    position: relative;
    width: 100%;
    max-width: 18rem;
    aspect-ratio: 3 / 2;
    margin-top: 3rem;
    perspective: 900px;
    animation: float 4s ease-in-out infinite;
}

.envelope > span {
    position: absolute;
    display: block;
}

.back,
.front {
    inset: 0;
    border-radius: 10px;
    background: var(--inv-accent);
}

.back {
    filter: brightness(0.82);
}

.front {
    z-index: 3;
    clip-path: polygon(0 0, 50% 55%, 100% 0, 100% 100%, 0 100%);
    box-shadow: inset 0 -30px 50px rgb(0 0 0 / 0.12);
}

.flap {
    z-index: 4;
    inset: 0 0 40% 0;
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    background: var(--inv-accent);
    filter: brightness(1.08);
    transform-origin: top;
    transition: transform 0.6s ease 0.2s, z-index 0s linear 0.5s;
}

.letter {
    z-index: 2;
    inset: 8% 6%;
    display: flex !important;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 0.75rem;
    border-radius: 8px;
    background: var(--inv-bg);
    color: var(--inv-ink);
    transition: transform 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) 0.7s;
}

.seal {
    z-index: 5;
    left: calc(50% - 1.6rem);
    top: calc(60% - 1.6rem);
    display: flex !important;
    height: 3.2rem;
    width: 3.2rem;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: var(--inv-bg);
    color: var(--inv-accent);
    box-shadow: 0 6px 16px rgb(0 0 0 / 0.25);
    transition: transform 0.3s ease, opacity 0.3s ease;
}

.is-open {
    animation: none;
}

.is-open .seal {
    opacity: 0;
    transform: scale(1.8);
}

.is-open .flap {
    z-index: 1;
    transform: rotateX(180deg);
}

.is-open .letter {
    transform: translateY(-62%);
}

.hint {
    animation: pulse 1.8s ease-in-out infinite;
}

.pin {
    animation: float 3s ease-in-out infinite;
}

/* Page turns */
.forward-enter-active,
.forward-leave-active,
.back-enter-active,
.back-leave-active {
    transition: transform 0.7s cubic-bezier(0.7, 0, 0.2, 1), opacity 0.6s ease;
    backface-visibility: hidden;
}

.forward-enter-from,
.back-leave-to {
    opacity: 0;
    transform: perspective(1200px) translateX(70%) rotateY(-35deg) scale(0.9);
}

.forward-leave-to,
.back-enter-from {
    opacity: 0;
    transform: perspective(1200px) translateX(-70%) rotateY(35deg) scale(0.9);
}

/* What is on a page arrives one piece after another. */
.stagger > * {
    animation: rise 0.8s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.stagger > :nth-child(2) { animation-delay: 0.15s; }
.stagger > :nth-child(3) { animation-delay: 0.3s; }
.stagger > :nth-child(4) { animation-delay: 0.45s; }
.stagger > :nth-child(5) { animation-delay: 0.6s; }
.stagger > :nth-child(6) { animation-delay: 0.75s; }

/* Petals, confetti, clouds or sparks, by theme. */
.shape {
    position: absolute;
    top: -5%;
    background: var(--inv-accent);
    border-radius: 999px;
    opacity: 0;
    animation: fall linear infinite;
}

.drift-floral .shape { border-radius: 100% 0 100% 0; }
.drift-minimal .shape { border-radius: 100% 0 100% 0; transform: scaleX(0.6); }
.drift-petrecere .shape { border-radius: 2px; }
.drift-eleganta .shape { scale: 0.5; box-shadow: 0 0 10px 2px var(--inv-accent); }

@keyframes fall {
    0% { opacity: 0; translate: 0 0; rotate: 0deg; }
    10%, 85% { opacity: 0.45; }
    100% { opacity: 0; translate: 40px 110vh; rotate: 540deg; }
}

@keyframes rise {
    from { opacity: 0; transform: translateY(28px) scale(0.96); }
}

@keyframes float {
    50% { translate: 0 -10px; }
}

@keyframes pulse {
    50% { opacity: 0.4; }
}

@media (prefers-reduced-motion: reduce) {
    .shape {
        display: none;
    }

    .story *,
    .story {
        animation: none !important;
        transition-duration: 0.01s !important;
        transition-delay: 0s !important;
    }
}
</style>
