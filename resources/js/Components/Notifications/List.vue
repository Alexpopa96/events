<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { IconArrowRight, IconBell, IconBellOff, IconCheckCircle, IconWarning, IconSparkle } from '@/icons';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    notifications: { type: Object, required: true },
});

const TONES = {
    success: { icon: IconCheckCircle, tile: 'bg-success-100 text-success-600', bar: 'bg-success-500', label: 'Succes' },
    danger: { icon: IconWarning, tile: 'bg-danger-50 text-danger-600', bar: 'bg-danger-500', label: 'Atenție' },
    info: { icon: IconSparkle, tile: 'bg-ivt-paper-2 text-primary', bar: 'bg-brand', label: 'Info' },
};
const tone = (item) => TONES[item.tone] ?? TONES.info;

const filter = ref('all');
const unreadOnPage = computed(() => props.notifications.data.filter((item) => !item.read).length);
const tabs = computed(() => [
    { key: 'all', label: 'Toate', count: props.notifications.data.length },
    { key: 'unread', label: 'Necitite', count: unreadOnPage.value },
]);
const visible = computed(() => (filter.value === 'unread'
    ? props.notifications.data.filter((item) => !item.read)
    : props.notifications.data));

const open = (notification) => {
    router.post(route('notifications.read', notification.id));
};
</script>

<template>
    <div>
        <div v-if="notifications.data.length" class="mb-6 flex flex-wrap items-center justify-between gap-4 max-lg:mb-4">
            <div class="grid w-full max-w-md grid-cols-2 gap-1 rounded-full bg-ivt-paper-3 p-1 max-lg:max-w-none" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="filter === tab.key"
                    class="pressable flex min-w-0 items-center justify-center gap-2 rounded-full px-4 py-2.5 text-[13.5px] font-semibold transition-all"
                    :class="filter === tab.key ? 'bg-white text-primary shadow-ivt-soft' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                    @click="filter = tab.key"
                >
                    <span class="truncate">{{ tab.label }}</span>
                    <span class="tabular-nums opacity-60">{{ tab.count }}</span>
                </button>
            </div>
            <div v-if="$slots.actions" class="hidden lg:block">
                <slot name="actions" />
            </div>
        </div>

        <TransitionGroup
            v-if="visible.length"
            tag="ul"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-5 xl:grid-cols-3"
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-2 opacity-0"
        >
            <li v-for="item in visible" :key="item.id" class="min-w-0">
                <button
                    type="button"
                    class="pressable group relative flex h-full w-full items-start gap-3 overflow-hidden rounded-[28px] bg-white p-4 text-left lg:p-5"
                    @click="open(item)"
                >
                    <span v-if="!item.read" class="absolute inset-y-0 left-0 w-1.5" :class="tone(item).bar" />

                    <span
                        class="relative flex h-12 w-12 flex-none items-center justify-center rounded-2xl"
                        :class="item.read ? 'bg-ivt-paper-2 text-ivt-ink-faint' : tone(item).tile"
                    >
                        <component :is="tone(item).icon" class="h-6 w-6" stroke-width="1.5" />
                    </span>

                    <span class="relative min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span
                                v-if="!item.read"
                                class="rounded-full bg-ivt-ink px-2 py-0.5 text-[9.5px] font-extrabold uppercase tracking-[0.1em] text-ivt-accent-bright"
                            >Nou</span>
                            <span class="text-[12px] text-ivt-ink-faint">{{ item.created_at }}</span>
                        </span>
                        <span
                            class="mt-1 block font-display text-[17px] leading-tight transition-colors group-hover:text-primary"
                            :class="item.read ? '!font-semibold text-ivt-ink-soft' : '!font-extrabold text-ivt-ink'"
                        >{{ item.title }}</span>
                        <span v-if="item.body" class="mt-1 line-clamp-2 block text-[13.5px] leading-relaxed text-ivt-ink-soft">{{ item.body }}</span>
                    </span>

                    <IconArrowRight class="relative mt-1 h-4 w-4 flex-none text-ivt-ink-faint transition-transform duration-300 group-hover:translate-x-0.5 group-hover:text-primary" stroke-width="2.5" />
                </button>
            </li>
        </TransitionGroup>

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
