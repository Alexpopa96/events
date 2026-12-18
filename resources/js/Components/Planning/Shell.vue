<script setup>
/* The frame of the "Organizare" screens: violet header, the four tabs, page content. */
import { Link } from '@inertiajs/vue3';
import ConfirmSheet from '@/Components/Planning/ConfirmSheet.vue';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import { IconCheckCircle, IconMoney, IconEnvelope, IconUsersGroup, IconSparkle, IconArrowRight, IconStarFilled, IconClipboardList, IconSquaresFour, IconCamera } from '@/icons';

defineProps({
    title: { type: String, required: true },
    active: { type: String, required: true },
    hasEvent: { type: Boolean, default: true },
    // Set on the pages of the Plus package, to move between them without going back.
    sub: { type: String, default: '' },
});

const tabs = [
    { key: 'checklist', label: 'Checklist', route: 'planning.checklist', icon: IconCheckCircle },
    { key: 'budget', label: 'Buget', route: 'planning.budget', icon: IconMoney },
    { key: 'guests', label: 'Invitați', route: 'planning.guests', icon: IconEnvelope },
    { key: 'team', label: 'Echipa', route: 'planning.team', icon: IconUsersGroup },
    { key: 'plus', label: 'Plus', route: 'planning.plus', icon: IconStarFilled },
];

const plusPages = [
    { key: 'tables', label: 'Mese', route: 'planning.tables', icon: IconSquaresFour },
    { key: 'menu', label: 'Meniuri', route: 'planning.menu', icon: IconClipboardList },
    { key: 'album', label: 'Album', route: 'planning.album', icon: IconCamera },
];
</script>

<template>
    <ClientLayout :title="title" full-bleed>
        <div class="bg-gradient-to-br from-primary-deep to-primary pb-14 pt-6 text-white">
            <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h1 class="font-display text-[28px] font-extrabold leading-tight tracking-tight !text-white">{{ title }}</h1>
                        <div class="mt-3"><slot name="hero" /></div>
                    </div>
                    <slot name="aside" />
                </div>
            </div>
        </div>

        <div class="mx-auto -mt-8 max-w-[1600px] px-3 pb-10 sm:px-6 lg:px-8">
            <nav class="grid grid-cols-5 gap-1 rounded-[24px] bg-white p-1.5 shadow-[0_18px_40px_-14px_rgba(11,16,32,0.4)] ring-1 ring-primary/10" aria-label="Organizare">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="route(tab.route)"
                    class="pressable flex flex-col items-center gap-1 rounded-[18px] py-2.5 text-[11px] font-bold"
                    :class="active === tab.key ? 'bg-primary text-white shadow-glow-primary' : 'text-ivt-ink-soft'"
                    :aria-current="active === tab.key ? 'page' : undefined"
                >
                    <component :is="tab.icon" class="h-5 w-5" />
                    {{ tab.label }}
                </Link>
            </nav>

            <nav v-if="sub" class="mt-3 grid grid-cols-3 gap-2" aria-label="Eveniment Plus">
                <Link
                    v-for="item in plusPages"
                    :key="item.key"
                    :href="route(item.route)"
                    class="pressable flex items-center justify-center gap-1.5 rounded-full py-2.5 text-[13px] font-bold"
                    :class="sub === item.key ? 'bg-ivt-ink text-white shadow-ivt-deep' : 'bg-white text-ivt-ink-soft shadow-[0_8px_22px_-10px_rgba(11,16,32,0.25)] ring-1 ring-primary/10'"
                    :aria-current="sub === item.key ? 'page' : undefined"
                >
                    <component :is="item.icon" class="h-4 w-4" />
                    {{ item.label }}
                </Link>
            </nav>

            <div class="mt-4 space-y-4">
                <!-- The team tab stays usable: an invitation can be accepted without an event of one's own. -->
                <Link v-if="!hasEvent && active !== 'team'" :href="route('my-event.edit')" class="pressable flex items-center gap-4 rounded-[28px] bg-white p-5 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10">
                    <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconSparkle class="h-6 w-6" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-[18px] font-bold">Spune-ne ce organizezi</span>
                        <span class="block text-[13px] text-ivt-ink-soft">Apoi îți pregătim checklist-ul, bugetul și lista de invitați.</span>
                    </span>
                    <IconArrowRight class="h-5 w-5 flex-none text-primary" />
                </Link>
                <slot v-else />
            </div>
        </div>
        <ConfirmSheet />
    </ClientLayout>
</template>
