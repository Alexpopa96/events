<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import ClientAccountLayout from '@/Layouts/ClientAccountLayout.vue';
import Inbox from '@/Components/Messages/Inbox.vue';

const props = defineProps({
    conversations: Array,
    active: Object,
    activeId: Number,
    listings: Array,
});

// Desktop: the chat fills exactly what is left of the viewport under the heading,
// so the page itself never needs to scroll.
const wrapper = ref(null);
const chatHeight = ref(null);
const fit = () => {
    if (!wrapper.value || !window.matchMedia('(min-width: 1024px)').matches) {
        chatHeight.value = null;
        return;
    }
    const top = wrapper.value.getBoundingClientRect().top + window.scrollY;
    chatHeight.value = `${Math.max(448, Math.floor(window.innerHeight - top - 32))}px`;
};
onMounted(() => {
    nextTick(fit);
    window.addEventListener('resize', fit);
});
onBeforeUnmount(() => window.removeEventListener('resize', fit));

const total = computed(() => props.conversations?.length ?? 0);
const unread = computed(() => (props.conversations ?? []).filter((conversation) => conversation.unread).length);
</script>

<template>
    <ClientAccountLayout title="Mesajele mele" active="messages" top-menu :mobile-hero="false">
        <template #heading>
            <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 py-1 pl-1.5 pr-3.5 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                <span class="rounded-full bg-brand px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wider text-white">{{ unread }}</span>
                {{ unread === 1 ? 'conversație necitită' : 'conversații necitite' }} · {{ total }} în total
            </p>

            <h1 class="mt-4 text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink sm:text-[44px] lg:text-[40px]">
                Vorbește direct cu furnizorii,
                <span class="relative whitespace-nowrap">
                    <span class="text-gradient">fără intermediari.</span>
                    <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                </span>
            </h1>
        </template>

        <div id="mesaje" ref="wrapper" class="scroll-mt-28 lg:scroll-mt-36">
            <Inbox
                side="client"
                :conversations="conversations"
                :active="active"
                :listings="listings"
                :style="chatHeight ? { height: chatHeight, maxHeight: 'none' } : undefined"
                height-class="h-[calc(100dvh-12rem)] lg:h-[calc(100dvh-9rem)] max-h-[720px] min-h-[28rem]"
            />
        </div>
    </ClientAccountLayout>
</template>
