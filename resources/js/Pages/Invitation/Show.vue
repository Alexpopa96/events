<script setup>
/* What a guest sees: the invitation and the answer. No account, no site menus. */
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import Story from '@/Components/Invitations/Story.vue';
import PersonalRsvp from '@/Components/Invitations/PersonalRsvp.vue';
import { IconHeart, IconCalendarDays, IconMapPin, IconClock } from '@/icons';

const props = defineProps({
    token: { type: String, required: true },
    invitation: { type: Object, required: true },
    guest: { type: Object, required: true },
    closed: { type: Boolean, default: false },
    menuOptions: { type: Array, default: () => [] },
    // The paid design of the invitation, when there is one.
    design: { type: Object, default: null },
});

// The pieces of the date, read as local so the day never shifts with the timezone.
const day = computed(() => {
    if (!props.invitation.date) return null;
    const date = new Date(`${props.invitation.date}T00:00`);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return {
        number: date.getDate(),
        month: date.toLocaleDateString('ro-RO', { month: 'long' }),
        weekday: date.toLocaleDateString('ro-RO', { weekday: 'long' }),
        year: date.getFullYear(),
        left: Math.round((date - today) / 86400000),
    };
});

const place = computed(() => [props.invitation.venue, props.invitation.address].filter(Boolean).join(', '));
const map = computed(() => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(place.value)}`);

// An all-day entry when no hour was given, otherwise six hours from the start.
const calendar = computed(() => {
    const { date, time, title } = props.invitation;
    if (!date) return null;
    const stamp = (value) => `${value.getFullYear()}${String(value.getMonth() + 1).padStart(2, '0')}${String(value.getDate()).padStart(2, '0')}T${String(value.getHours()).padStart(2, '0')}${String(value.getMinutes()).padStart(2, '0')}00`;
    const start = new Date(`${date}T${time || '00:00'}`);
    const end = new Date(start.getTime() + (time ? 6 : 24) * 3600000);
    const dates = time ? `${stamp(start)}/${stamp(end)}` : `${stamp(start).slice(0, 8)}/${stamp(end).slice(0, 8)}`;

    return `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${dates}&location=${encodeURIComponent(place.value)}`;
});
</script>

<template>
    <Head :title="invitation.title">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <!-- A paid design is shown animated, page by page; an answer given opens straight on it. -->
    <Story v-if="design" :design="design" :data="invitation" :guest-name="guest.name" :start-at-end="guest.status !== 'pending'">
        <PersonalRsvp v-bind="{ token, invitation, guest, closed, menuOptions }" />
    </Story>

    <main v-else class="relative min-h-dvh overflow-hidden bg-gradient-to-b from-primary-deep via-primary to-primary-deep px-4 pb-10 pt-8 font-invita text-ivt-ink">
        <span class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-ivt-accent-bright/25 blur-3xl animate-float-slow" aria-hidden="true" />
        <span class="pointer-events-none absolute -right-28 top-1/3 h-80 w-80 rounded-full bg-white/15 blur-3xl animate-float-slower" aria-hidden="true" />

        <div class="relative mx-auto max-w-md space-y-4">
            <header class="rise text-center text-white">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/30 backdrop-blur"><IconHeart class="h-8 w-8 text-ivt-accent-bright" /></span>
                <p class="mt-5 text-[12px] font-bold uppercase tracking-[0.24em] text-white/70">Ești invitat</p>
                <h1 class="mt-3 text-balance font-display text-[38px] font-extrabold leading-[1.05] tracking-tight !text-white">{{ invitation.title }}</h1>
                <p class="mt-5 font-display text-[18px] font-bold text-ivt-accent-bright">Dragă {{ guest.name }},</p>
                <p class="mx-auto mt-1.5 max-w-sm whitespace-pre-line text-[15px] leading-relaxed text-white/85">{{ invitation.message }}</p>
            </header>

            <section v-if="day || place" class="rise rounded-[32px] bg-white p-5 shadow-ivt-deep" style="animation-delay: 0.08s">
                <div v-if="day" class="text-center">
                    <p class="text-[13px] font-bold uppercase tracking-[0.2em] text-ivt-ink-faint">{{ day.weekday }}</p>
                    <p class="mt-1 font-display text-[72px] font-extrabold leading-none text-primary">{{ day.number }}</p>
                    <p class="font-display text-[19px] font-bold capitalize">{{ day.month }} {{ day.year }}</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2 text-[12.5px] font-bold">
                        <span v-if="invitation.time" class="flex items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5"><IconClock class="h-4 w-4 text-primary" /> ora {{ invitation.time }}</span>
                        <span v-if="day.left >= 0" class="rounded-full bg-ivt-accent-bright px-3 py-1.5 text-ivt-accent-ink">{{ day.left === 0 ? 'Astăzi!' : day.left === 1 ? 'Mâine!' : `Peste ${day.left} zile` }}</span>
                    </div>
                </div>

                <div v-if="place" class="mt-4 rounded-3xl bg-ivt-paper-2 p-4 text-center">
                    <p class="font-display text-[17px] font-bold">{{ invitation.venue || invitation.address }}</p>
                    <p v-if="invitation.venue && invitation.address" class="mt-0.5 text-[13px] text-ivt-ink-soft">{{ invitation.address }}</p>
                </div>

                <div class="mt-3 grid gap-2" :class="place && calendar ? 'grid-cols-2' : ''">
                    <a v-if="place" :href="map" target="_blank" rel="noopener" class="pressable flex items-center justify-center gap-2 rounded-full bg-primary/10 py-3 text-[13px] font-bold text-primary"><IconMapPin class="h-4 w-4" /> Vezi harta</a>
                    <a v-if="calendar" :href="calendar" target="_blank" rel="noopener" class="pressable flex items-center justify-center gap-2 rounded-full bg-primary/10 py-3 text-[13px] font-bold text-primary"><IconCalendarDays class="h-4 w-4" /> În calendar</a>
                </div>
            </section>

            <PersonalRsvp v-bind="{ token, invitation, guest, closed, menuOptions }" class="rise" style="animation-delay: 0.16s" />
        </div>
    </main>
</template>

<style scoped>
.rise {
    animation: rise 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise {
        animation: none;
    }
}
</style>
