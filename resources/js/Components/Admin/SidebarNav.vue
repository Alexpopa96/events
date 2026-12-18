<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconSquaresFour,
    IconUsers,
    IconStorefront,
    IconMegaphone,
    IconChatText,
    IconStar,
    IconCreditCard, IconEnvelope,
    IconStack,
    IconFileText,
    IconSettings,
    IconBookOpen,
} from '@/icons';

defineEmits(['navigate']);

const page = usePage();

const isUrl = (path) => {
    const current = page.url.replace(/^\//, '').split('?')[0];
    return path === '' ? current === '' : current.startsWith(path);
};

const can = computed(() => page.props.auth.can);
const pendingProviders = computed(() => page.props.adminBadges?.pendingProviders ?? 0);
const pendingListings = computed(() => page.props.adminBadges?.pendingListings ?? 0);
const pendingQuoteRequests = computed(() => page.props.adminBadges?.pendingQuoteRequests ?? 0);
const pendingCategories = computed(() => page.props.adminBadges?.pendingCategories ?? 0);
const pendingReviews = computed(() => page.props.adminBadges?.pendingReviews ?? 0);

const generalItems = computed(() => [
    {
        label: 'Dashboard',
        icon: IconSquaresFour,
        href: '/dashboard',
        show: can.value.viewDashboard,
        active: isUrl('dashboard') || isUrl(''),
    },
].filter((item) => item.show));

const marketplaceItems = computed(() => [
    {
        label: 'Furnizori',
        icon: IconStorefront,
        href: '/administration/providers',
        show: can.value.moderateProviders,
        active: isUrl('administration/providers'),
        badge: pendingProviders.value || null,
    },
    {
        label: 'Anunțuri',
        icon: IconMegaphone,
        href: '/administration/listings',
        show: can.value.moderateListings,
        active: isUrl('administration/listings'),
        badge: pendingListings.value || null,
    },
    {
        label: 'Cereri de ofertă',
        icon: IconChatText,
        href: '/administration/quote-requests',
        show: can.value.moderateQuoteRequests,
        active: isUrl('administration/quote-requests'),
        badge: pendingQuoteRequests.value || null,
    },
].filter((item) => item.show));

const contentItems = computed(() => [
    {
        label: 'Recenzii',
        icon: IconStar,
        href: '/administration/reviews',
        show: can.value.moderateReviews,
        active: isUrl('administration/reviews'),
        badge: pendingReviews.value || null,
    },
    {
        label: 'Nomenclatoare',
        icon: IconBookOpen,
        href: '/administration/nomenclatures',
        show: can.value.viewCategories,
        active: isUrl('administration/nomenclatures'),
        badge: pendingCategories.value || null,
    },
].filter((item) => item.show));

const billingItems = computed(() => [
    {
        label: 'Abonamente',
        icon: IconCreditCard,
        href: '/administration/subscriptions',
        show: can.value.viewSubscriptions,
        active: isUrl('administration/subscriptions'),
    },
    {
        label: 'Invitații',
        icon: IconEnvelope,
        href: '/administration/invitatii',
        show: can.value.managePlatformSettings,
        active: isUrl('administration/invitatii'),
    },
    {
        label: 'Ghiduri',
        icon: IconFileText,
        href: '/administration/articles',
        show: can.value.managePlatformSettings,
        active: isUrl('administration/articles'),
    },
    {
        label: 'Facturi',
        icon: IconFileText,
        href: '/administration/invoices',
        show: can.value.viewSubscriptions,
        active: isUrl('administration/invoices'),
    },
    {
        label: 'Planuri',
        icon: IconStack,
        href: '/administration/subscription-plans',
        show: can.value.viewSubscriptions,
        active: isUrl('administration/subscription-plans'),
    },
].filter((item) => item.show));

const platformItems = computed(() => [
    {
        label: 'Setări platformă',
        icon: IconSettings,
        href: '/administration/settings',
        show: can.value.managePlatformSettings,
        active: isUrl('administration/settings'),
    },
].filter((item) => item.show));

const accountItems = computed(() => [
    { label: 'Utilizatori', icon: IconUsers, href: '/administration/users', show: can.value.viewUsers, active: isUrl('administration/users') },
].filter((item) => item.show));

const sections = computed(() => {
    const administration = can.value.viewAdministration
        ? [
            { title: 'Marketplace', items: marketplaceItems.value },
            { title: 'Conținut', items: contentItems.value },
            { title: 'Monetizare', items: billingItems.value },
            { title: 'Conturi', items: accountItems.value },
            { title: 'Platformă', items: platformItems.value },
        ]
        : [];

    return [{ title: 'General', items: generalItems.value }, ...administration].filter((section) => section.items.length);
});
</script>

<template>
    <nav class="flex-1 overflow-y-auto -mx-1 px-1">
        <div v-for="(section, index) in sections" :key="section.title" :class="index > 0 ? 'mt-4' : ''">
            <p class="px-3 mb-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-ivt-ink-soft/50">{{ section.title }}</p>
            <div class="space-y-0.5">
                <Link
                    v-for="item in section.items"
                    :key="item.label"
                    :href="item.href"
                    @click="$emit('navigate')"
                    class="group flex items-center gap-3 px-3 py-1 rounded-xl text-sm font-medium transition-all duration-200 ease-out"
                    :class="item.active
                        ? 'bg-gradient-to-b from-primary-bright to-primary text-white shadow-glow-primary'
                        : 'text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-primary'"
                >
                    <span
                        class="flex items-center justify-center w-7 h-7 rounded-lg flex-none transition-all duration-200 ease-out"
                        :class="item.active
                            ? 'bg-white/15 ring-1 ring-ivt-accent-bright/40'
                            : 'bg-ivt-paper-2 text-ivt-ink-soft group-hover:text-primary group-hover:bg-white group-hover:shadow-sm'"
                    >
                        <component :is="item.icon" class="w-[18px] h-[18px]" />
                    </span>
                    <span class="flex-1">{{ item.label }}</span>
                    <span
                        v-if="item.badge"
                        class="flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-[11px] font-semibold rounded-full"
                        :class="item.active ? 'bg-white/20 text-white' : 'bg-ivt-blue/15 text-ivt-blue'"
                    >
                        {{ item.badge }}
                    </span>
                </Link>
            </div>
        </div>
    </nav>
</template>
