<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconHome,
    IconStack,
    IconCreditCard,
    IconInboxArrowDown,
    IconStorefront,
    IconCalendarDays,
    IconChats,
    IconCurrency,
    IconStar,
    IconTag,
    IconWallet,
} from '@/icons';
defineEmits(['navigate']);

const page = usePage();
const newLeads = computed(() => page.props.providerNav?.new_leads ?? 0);
const unreadMessages = computed(() => page.props.unreadMessages ?? 0);
const unansweredReviews = computed(() => page.props.providerNav?.unanswered_reviews ?? 0);
const awaitingOffers = computed(() => page.props.providerNav?.awaiting_offers ?? 0);

const sections = computed(() => [
    { title: 'Meniu', items: [
        { label: 'Prezentare', icon: IconHome, href: route('provider.dashboard'), current: route().current('provider.dashboard') },
    ] },
    { title: 'Activitate', items: [
        { label: 'Anunțurile mele', icon: IconStack, href: route('provider.listings.index'), current: route().current('provider.listings.*') },
        { label: 'Mesaje', icon: IconChats, href: route('provider.messages.index'), current: route().current('provider.messages.*'), badge: unreadMessages.value },
        { label: 'Cereri clienți', icon: IconInboxArrowDown, href: route('provider.leads.index'), current: route().current('provider.leads.*'), badge: newLeads.value },
        { label: 'Ofertele mele', icon: IconCurrency, href: route('provider.offers.index'), current: route().current('provider.offers.*'), badge: awaitingOffers.value },
        { label: 'Rezervările mele', icon: IconWallet, href: route('provider.bookings.index'), current: route().current('provider.bookings.*') },
        { label: 'Calendar', icon: IconCalendarDays, href: route('provider.availability.index'), current: route().current('provider.availability.*') },
        { label: 'Promoții', icon: IconTag, href: route('provider.discounts.index'), current: route().current('provider.discounts.*') },
        { label: 'Recenzii', icon: IconStar, href: route('provider.reviews.index'), current: route().current('provider.reviews.*'), badge: unansweredReviews.value },
    ] },
    { title: 'Companie', items: [
        { label: 'Abonament & facturi', icon: IconCreditCard, href: route('provider.subscription.index'), current: route().current('provider.subscription.*') },
        { label: 'Profil companie', icon: IconStorefront, href: route('provider.profile.edit'), current: route().current('provider.profile.*') },
    ] },
]);
</script>

<template>
    <nav class="flex-1 min-h-0 overflow-y-auto" aria-label="Navigare principală">
        <div v-for="(section, index) in sections" :key="section.title" :class="index > 0 ? 'mt-5' : ''">
            <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-ivt-ink-faint">{{ section.title }}</p>
            <div class="space-y-0.5">
                <Link
                    v-for="item in section.items"
                    :key="item.label"
                    :href="item.href"
                    @click="$emit('navigate')"
                    class="group relative flex items-center gap-3 rounded-2xl px-2 py-1.5 text-sm transition-colors duration-200"
                    :class="item.current
                        ? 'bg-primary/10 font-semibold text-primary'
                        : 'font-medium text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink'"
                    :aria-current="item.current ? 'page' : undefined"
                >
                    <span
                        class="flex h-8 w-8 flex-none items-center justify-center rounded-xl transition-all duration-200"
                        :class="item.current
                            ? 'bg-gradient-to-b from-primary-bright to-primary text-white shadow-glow-primary'
                            : 'bg-ivt-paper-2 group-hover:bg-white group-hover:text-primary group-hover:shadow-sm'"
                    >
                        <component :is="item.icon" class="h-[18px] w-[18px]" />
                    </span>
                    <span class="flex-1 truncate">{{ item.label }}</span>
                    <span
                        v-if="item.badge"
                        class="flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-primary px-1.5 text-[11px] font-semibold text-white"
                    >{{ item.badge > 99 ? '99+' : item.badge }}</span>
                </Link>
            </div>
        </div>
    </nav>
</template>
