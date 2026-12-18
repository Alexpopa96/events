<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { IconBell, IconBellOff, IconCalendarBlank, IconArrowRight, IconChats, IconCheck, IconCurrency, IconEnvelope, IconMoney, IconSparkle, IconStar, IconStorefront, IconWarning } from '@/icons';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    notifications: { type: Object, required: true },
});

// Each subject has its own colour and name, so the feed can be scanned without reading it.
const TOPICS = {
    offer: { match: /#oferte|\/oferte|\/oferta/, label: 'Ofertă', action: 'Vezi oferta', icon: IconCurrency, tile: 'from-primary-bright to-ivt-blue', chip: 'bg-primary/10 text-primary' },
    message: { match: /mesaje/, label: 'Mesaj', action: 'Răspunde', icon: IconChats, tile: 'from-ivt-blue to-ivt-blue-bright', chip: 'bg-ivt-blue-soft text-ivt-blue' },
    review: { match: /recenzi/, label: 'Recenzie', action: 'Vezi recenzia', icon: IconStar, tile: 'from-ivt-accent to-warning-400', chip: 'bg-warning-100 text-warning-700' },
    request: { match: /cereri|cererile/, label: 'Cerere', action: 'Deschide cererea', icon: IconEnvelope, tile: 'from-primary-deep to-primary-bright', chip: 'bg-ivt-sand text-primary-deep' },
    calendar: { match: /calendar|promov/, label: 'Calendar', action: 'Deschide', icon: IconCalendarBlank, tile: 'from-ivt-blue to-primary', chip: 'bg-ivt-blue-soft text-ivt-blue' },
    billing: { match: /abonament|factur/, label: 'Abonament', action: 'Vezi detaliile', icon: IconMoney, tile: 'from-success-600 to-success-400', chip: 'bg-success-100 text-success-700' },
    listing: { match: /anunt/, label: 'Anunț', action: 'Vezi anunțul', icon: IconStorefront, tile: 'from-primary to-ivt-blue', chip: 'bg-primary/10 text-primary' },
};
const OTHER = { label: 'Noutate', action: 'Deschide', icon: IconSparkle, tile: 'from-primary to-ivt-blue', chip: 'bg-primary/10 text-primary' };

const meta = (item) => {
    const topic = Object.values(TOPICS).find(({ match }) => match.test(item.url ?? '')) ?? OTHER;
    // A problem looks like a problem, whatever it is about.
    return item.tone === 'danger' ? { ...topic, icon: IconWarning, tile: 'from-danger-600 to-danger-400', chip: 'bg-danger-50 text-danger-700' } : topic;
};

const filter = ref('all');
const page = usePage();
const unreadTotal = computed(() => page.props.unreadNotifications ?? 0);
const unreadOnPage = computed(() => props.notifications.data.filter((item) => !item.read).length);
const hasUnread = computed(() => unreadTotal.value > 0 || unreadOnPage.value > 0);
const readAll = () => router.post(route('notifications.read-all'), {}, { preserveScroll: true });
const tabs = computed(() => [
    { key: 'all', label: 'Toate', count: props.notifications.data.length },
    { key: 'unread', label: 'Necitite', count: unreadOnPage.value },
]);
const visible = computed(() => (filter.value === 'unread'
    ? props.notifications.data.filter((item) => !item.read)
    : props.notifications.data));

// The server already sorts newest first, so groups come out in order.
const groups = computed(() => visible.value.reduce((all, item) => {
    const last = all[all.length - 1];
    if (last?.label === item.group) last.items.push(item);
    else all.push({ label: item.group, items: [item] });
    return all;
}, []));

const open = (notification) => {
    router.post(route('notifications.read', notification.id), {}, { preserveState: false, preserveScroll: false });
};
</script>

<template>
    <div>
        <!-- Header: how much is waiting, at a glance -->
        <header class="relative mb-4 overflow-hidden rounded-[32px] bg-brand p-5 text-white shadow-glow-primary sm:p-7">
            <span class="pointer-events-none absolute -right-10 -top-14 h-48 w-48 rounded-full bg-white/15 blur-2xl" aria-hidden="true" />
            <span class="pointer-events-none absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-ivt-blue-bright/30 blur-2xl" aria-hidden="true" />
            <IconBell class="pointer-events-none absolute -bottom-5 right-4 h-32 w-32 -rotate-12 text-white/10" aria-hidden="true" />

            <div class="relative">
                <h1 class="text-sm font-semibold text-white/75">Notificări</h1>
                <p class="mt-1 flex items-baseline gap-2.5">
                    <span class="font-display text-[56px] !font-extrabold leading-none tabular-nums">{{ unreadTotal }}</span>
                    <span class="text-base font-semibold text-white/85">{{ unreadTotal === 1 ? 'necitită' : 'necitite' }}</span>
                </p>
                <p class="mt-1 text-[13px] text-white/70">{{ hasUnread ? `din ${notifications.total} în total` : 'Ești la zi cu toate.' }}</p>

                <button v-if="hasUnread" type="button" class="pressable mt-4 inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2.5 text-[13px] font-bold text-primary shadow-ivt-soft" @click="readAll">
                    <IconCheck class="h-4 w-4" stroke-width="2.5" /> Marchează toate ca citite
                </button>
            </div>
        </header>

        <div v-if="notifications.data.length" class="mb-5 flex gap-2" role="tablist">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                role="tab"
                :aria-selected="filter === tab.key"
                class="pressable flex items-center gap-2 rounded-full px-4 py-2 text-[13.5px] font-semibold transition-all"
                :class="filter === tab.key ? 'bg-ivt-ink text-white' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line hover:text-ivt-ink'"
                @click="filter = tab.key"
            >
                {{ tab.label }}
                <span class="min-w-[1.25rem] rounded-full px-1.5 text-center text-[11px] font-bold tabular-nums" :class="filter === tab.key ? 'bg-white/20' : 'bg-ivt-paper-3'">{{ tab.count }}</span>
            </button>
        </div>

        <div v-if="visible.length" class="space-y-6">
            <section v-for="group in groups" :key="group.label">
                <h2 class="mb-3 flex items-center gap-3 text-[13px] font-bold text-ivt-ink">
                    {{ group.label }} <span class="h-px flex-1 bg-ivt-line" />
                </h2>
                <TransitionGroup tag="ul" class="grid grid-cols-1 gap-3 lg:grid-cols-2 lg:gap-4 2xl:grid-cols-3" enter-active-class="transition duration-300 ease-out" enter-from-class="translate-y-2 opacity-0" appear>
                    <li v-for="item in group.items" :key="item.id" class="min-w-0">
                        <button
                            type="button"
                            class="pressable group relative flex h-full w-full items-start gap-4 overflow-hidden rounded-[28px] p-4 text-left transition-all duration-200 hover:-translate-y-0.5 sm:p-5"
                            :class="item.read ? 'bg-white shadow-md shadow-ivt-ink/10 ring-1 ring-ivt-ink/10 hover:ring-primary/40' : 'bg-ivt-sand shadow-md shadow-primary/15 ring-2 ring-primary/40 hover:ring-primary'"
                            @click="open(item)"
                        >
                            <!-- Side stripe: the quickest way to tell new from already seen. -->
                            <span class="absolute inset-y-0 left-0 w-2" :class="item.read ? 'bg-ivt-ink-faint/40' : 'bg-brand'" aria-hidden="true" />

                            <span
                                class="ml-1.5 flex h-14 w-14 flex-none items-center justify-center rounded-[20px] bg-gradient-to-br text-white"
                                :class="[meta(item).tile, item.read ? 'opacity-75' : 'shadow-lg shadow-primary/25']"
                            >
                                <component :is="meta(item).icon" class="h-7 w-7" stroke-width="1.5" />
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="item.read ? meta(item).chip : 'bg-white text-primary'">{{ meta(item).label }}</span>
                                    <span class="text-[12px] text-ivt-ink-faint">{{ item.created_at }}</span>
                                    <span v-if="!item.read" class="ml-auto inline-flex flex-none items-center gap-1.5 rounded-full bg-primary px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide text-white">
                                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white" /> Nouă
                                    </span>
                                    <span v-else class="ml-auto inline-flex flex-none items-center gap-1 text-[11px] font-semibold text-ivt-ink-faint">
                                        <IconCheck class="h-3.5 w-3.5" stroke-width="2.5" /> Citită
                                    </span>
                                </span>
                                <span class="mt-2 block text-[16px] leading-snug" :class="item.read ? 'font-semibold text-ivt-ink-soft' : '!font-extrabold text-ivt-ink'">{{ item.title }}</span>
                                <span v-if="item.body" class="mt-1 line-clamp-2 block text-[13.5px] leading-relaxed text-ivt-ink-soft">{{ item.body }}</span>
                                <span v-if="item.url" class="mt-2.5 inline-flex items-center gap-1.5 text-[13px] font-bold text-primary">
                                    {{ meta(item).action }}
                                    <IconArrowRight class="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" stroke-width="2.5" />
                                </span>
                            </span>
                        </button>
                    </li>
                </TransitionGroup>
            </section>
        </div>

        <div v-else class="flex flex-col items-center justify-center px-6 py-12 text-center max-lg:pb-8 max-lg:pt-4 lg:pb-24 lg:pt-8">
            <div class="relative mb-2 flex h-32 w-32 items-center justify-center" aria-hidden="true">
                <span class="absolute inset-0 rounded-full bg-gradient-to-br from-primary/20 to-ivt-blue/20 blur-xl" />
                <span class="absolute inset-3 rounded-full border border-primary/15 bg-white/60" />
                <span class="absolute inset-7 rounded-full bg-gradient-to-br from-primary-bright to-primary shadow-glow-primary" />
                <component :is="notifications.data.length ? IconBell : IconBellOff" class="relative h-9 w-9 text-white" stroke-width="1.5" />
            </div>
            <p class="mt-3 font-display text-[24px] !font-bold tracking-tight text-ivt-ink sm:text-[28px]">
                {{ notifications.data.length ? 'Ești la zi cu toate' : 'Nicio notificare' }}
            </p>
            <p class="mt-2 max-w-[19rem] text-[14.5px] leading-relaxed text-ivt-ink-soft sm:max-w-md sm:text-[15.5px]">
                {{ notifications.data.length ? 'Nu ai notificări necitite pe această pagină.' : 'Vei vedea aici actualizările despre cererile și contul tău.' }}
            </p>
        </div>

        <div class="mt-8">
            <Pagination :name="notifications" :links="notifications.links" v-if="notifications.total > notifications.per_page" />
        </div>
    </div>
</template>
