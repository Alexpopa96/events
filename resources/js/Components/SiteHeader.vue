<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Dialog, DialogPanel, TransitionChild, TransitionRoot } from '@headlessui/vue';
import {
    IconUserCircle,
    IconClipboardList,
    IconCheckCircle,
    IconHeart,
    IconScale,
    IconSignOut,
    IconChats,
    IconBell,
    IconLock,
    IconX,
    IconBookmark,
    IconMagnifyingGlass,
    IconSquaresFour,
    IconStorefront,
    IconMap,
    IconEnvelope,
    IconFileText,
    IconSparkle,
    IconCaretDown,
    IconCaretRight,
    IconPlus,
    IconMegaphone,
    IconCaretLeft,
} from '@/icons';
import Logo from '@/Components/Logo.vue';
import EventSwitcher from '@/Components/Planning/EventSwitcher.vue';
import AssistantPanel from '@/Components/Planning/AssistantPanel.vue';
import PushNotificationToggle from '@/Components/PushNotificationToggle.vue';
import GlobalSearch from '@/Components/GlobalSearch.vue';
import NotificationsSheet from '@/Components/Notifications/Sheet.vue';
import { useLiveUnreadBadge } from '@/Composables/useLiveUnreadBadge';
import { useCompare } from '@/Composables/useCompare';
import { useFavoritesCount } from '@/Composables/useFavoritesCount';
import { useMobileMenu } from '@/Composables/useMobileMenu';
import { useAppScreen } from '@/Composables/useAppScreen';
import { primary } from '@/palette';

useLiveUnreadBadge();
const { screen, goBack } = useAppScreen();

const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.auth.can);
const unreadMessages = computed(() => page.props.unreadMessages ?? 0);
const unreadNotifications = computed(() => page.props.unreadNotifications ?? 0);

const accountMenuOpen = ref(false);
const { open: mobileMenuOpen } = useMobileMenu();

/* Drag the sheet down by its handle to dismiss it, like a native sheet. */
const sheetDrag = ref(0);
let dragStartY = null;
const onSheetTouchStart = (event) => {
    dragStartY = event.touches[0].clientY;
};
const onSheetTouchMove = (event) => {
    if (dragStartY === null) return;
    sheetDrag.value = Math.max(0, event.touches[0].clientY - dragStartY);
};
const onSheetTouchEnd = () => {
    if (sheetDrag.value > 110) mobileMenuOpen.value = false;
    sheetDrag.value = 0;
    dragStartY = null;
};

const closeAccountMenu = () => {
    accountMenuOpen.value = false;
};

const navLinks = [
    { label: 'Categorii', icon: IconSquaresFour, href: () => route('categories.index'), current: () => route().current('categories.*') },
    { label: 'Anunțuri', icon: IconMegaphone, href: () => route('listings.index'), current: () => route().current('listings.*') && !route().current('listings.map') },
    { label: 'Furnizori', icon: IconStorefront, href: () => route('providers.index'), current: () => route().current('providers.*') },
    { label: 'Invitații', icon: IconEnvelope, href: () => route('shop.index'), current: () => route().current('shop.*') || route().current('my-invitation.*') },
    { label: 'Hartă', icon: IconMap, href: () => route('listings.map'), current: () => route().current('listings.map') },
    {
        label: 'Cereri de ofertă',
        icon: IconFileText,
        href: () => {
            if (page.props.auth.isProvider) return route('provider.leads.index');
            if (can.value.submitQuoteRequest) return route('quote-requests.index');
            return route('quote-requests.browse');
        },
        current: () => route().current('provider.leads.*') || route().current('quote-requests.*'),
    },
    { label: 'Abonamente', icon: IconSparkle, href: () => route('subscriptions.index'), current: () => route().current('subscriptions.*'), hideForClient: true },
];

const isClient = computed(() => !!user.value && !page.props.auth.isProvider);
const visibleNavLinks = computed(() => navLinks.filter((item) => !(item.hideForClient && isClient.value)));

const postAdHref = computed(() => (can.value.submitQuoteRequest ? route('quote-requests.create') : '/register/client'));

const favoritesCount = useFavoritesCount();
const compare = useCompare();
const badge = (count) => (count > 99 ? '99+' : count);

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const logout = () => router.post(route('logout'));

const searchOpen = ref(false);

// The assistant is part of Eveniment Plus, bought for each event.
const assistantOpen = ref(false);
const selectedEvent = computed(() => page.props.myEvents?.items.find((event) => event.id === page.props.myEvents.currentId));
const showAssistant = computed(() => page.props.assistantEnabled && isClient.value && can.value.submitQuoteRequest && !!selectedEvent.value);
const hasEvents = computed(() => isClient.value && can.value.submitQuoteRequest && !!page.props.myEvents?.items.length);
const assistantButton = 'pressable flex h-10 flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-3 text-[13px] font-bold max-lg:bg-white/15 max-lg:text-white lg:bg-primary/10 lg:text-primary';
const notificationsOpen = ref(false);

// Lift the header with a shadow once the page is scrolled. Its height never
// changes, so sticky offsets on the pages below can rely on it.
const scrolled = ref(false);
const onScroll = () => {
    scrolled.value = window.scrollY > 8;
};

const onKeydown = (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        searchOpen.value = true;
    }
    if (event.key === 'Escape') closeAccountMenu();
};

// Phones tint the status bar to match the app bar; other layouts get theirs back.
let themeMeta;
let themeBefore;

let removeNavigateListener;
onMounted(() => {
    themeMeta = document.querySelector('meta[name="theme-color"]');
    themeBefore = themeMeta?.content;
    if (themeMeta && window.matchMedia('(max-width: 1023px)').matches) themeMeta.content = primary.deep;
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    removeNavigateListener = router.on('navigate', () => {
        accountMenuOpen.value = false;
        mobileMenuOpen.value = false;
    });
});
onUnmounted(() => {
    if (themeMeta) themeMeta.content = themeBefore;
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('scroll', onScroll);
    removeNavigateListener?.();
});
</script>

<template>
    <!-- Below lg this is the app bar; immersive screens draw their own. -->
    <header
        class="safe-top sticky top-0 z-50 font-invita transition-[background-color,box-shadow] duration-300 max-lg:bg-primary-deep lg:border-b lg:border-ivt-line"
        :class="[
            scrolled
                ? 'max-lg:shadow-ivt-soft lg:bg-white/80 lg:shadow-[0_10px_30px_-18px_rgba(11,16,32,0.25)] lg:backdrop-blur-xl lg:backdrop-saturate-150'
                : 'lg:bg-white/95 lg:shadow-[0_1px_2px_rgba(11,16,32,0.04)] lg:backdrop-blur-md',
            { 'max-lg:hidden': screen.immersive },
        ]"
    >
        <!-- Row 1: logo, search, account actions -->
        <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4 lg:gap-8">
                <Link href="/" class="hidden flex-none rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 lg:block">
                    <Logo />
                </Link>

                <div class="flex min-w-0 flex-1 items-center gap-2 lg:hidden">
                    <Link v-if="screen.root && !screen.title" href="/" class="flex-none">
                        <Logo size="sm" dark />
                    </Link>
                    <template v-else>
                        <button v-if="!screen.root" type="button" class="icon-btn pressable -ml-2 flex flex-none bg-white/10" aria-label="Înapoi" @click="goBack">
                            <IconCaretLeft class="h-5 w-5" stroke-width="2.5" />
                        </button>
                        <p class="truncate font-display text-[20px] font-semibold text-white">{{ screen.title }}</p>
                    </template>
                </div>

                <button
                    type="button"
                    @click="searchOpen = true"
                    class="group hidden h-11 min-w-0 max-w-2xl flex-1 items-center gap-2.5 rounded-full border border-ivt-line bg-white px-4 text-sm text-ivt-ink-faint transition-all duration-200 hover:border-primary/30 hover:shadow-sm lg:flex"
                >
                    <IconMagnifyingGlass class="h-[18px] w-[18px] flex-none text-ivt-ink-soft transition-colors group-hover:text-primary" />
                    <span class="flex-1 truncate text-left">Caută furnizori, servicii, orașe…</span>
                </button>

                <div class="flex flex-none items-center gap-1.5 lg:gap-2">
                    <button
                        type="button"
                        title="Caută"
                        aria-label="Caută"
                        @click="searchOpen = true"
                        class="icon-btn pressable flex md:flex lg:hidden"
                    >
                        <IconMagnifyingGlass class="h-[22px] w-[22px]" />
                    </button>

                    <template v-if="user">
                        <!-- Desktop: the selected event and its assistant. Phones get them on a row of their own, below. -->
                        <div v-if="hasEvents" class="hidden lg:contents">
                            <EventSwitcher />
                            <template v-if="showAssistant">
                                <button v-if="selectedEvent.plus" type="button" aria-haspopup="dialog" :class="assistantButton" @click="assistantOpen = true">
                                    <IconSparkle class="h-[18px] w-[18px] flex-none" /> Asistent
                                </button>
                                <Link v-else :href="route('planning.plus')" :class="assistantButton" aria-label="Asistent, disponibil cu Eveniment Plus">
                                    <IconLock class="h-4 w-4 flex-none" /> Asistent
                                </Link>
                            </template>
                        </div>
                        <Link
                            v-else-if="isClient && can.submitQuoteRequest"
                            :href="route('my-event.edit')"
                            class="btn-brand pressable flex h-10 flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 text-[13px] font-bold max-lg:!bg-none max-lg:!bg-ivt-accent-bright max-lg:!text-ivt-accent-ink"
                        >
                            <IconSparkle class="h-[18px] w-[18px]" />
                            <span class="sm:hidden">Eveniment</span>
                            <span class="hidden sm:inline">Evenimentul meu</span>
                        </Link>
                        <Link :href="compare.href.value" title="Compară anunțuri" aria-label="Compară anunțuri" class="icon-btn relative" :class="compare.items.value.length ? 'flex' : 'hidden sm:flex'">
                            <IconScale class="h-[22px] w-[22px]" />
                            <span v-if="compare.items.value.length" class="badge">{{ compare.items.value.length }}</span>
                        </Link>
                        <Link :href="route('favorites.index')" title="Favorite" aria-label="Favorite" class="nav-favorites icon-btn relative hidden sm:flex">
                            <IconHeart class="h-[22px] w-[22px]" />
                            <span v-if="favoritesCount" class="badge">{{ badge(favoritesCount) }}</span>
                        </Link>
                        <Link
                            v-if="can.submitQuoteRequest"
                            :href="route('messages.index')"
                            title="Mesaje"
                            aria-label="Mesaje"
                            class="icon-btn relative hidden sm:flex"
                        >
                            <IconChats class="h-[22px] w-[22px]" />
                            <span v-if="unreadMessages" class="badge">{{ badge(unreadMessages) }}</span>
                        </Link>
                        <span
                            v-else
                            title="În curând"
                            class="relative hidden h-10 w-10 cursor-not-allowed items-center justify-center rounded-full text-ivt-ink-soft/40 sm:flex"
                        >
                            <IconChats class="h-[22px] w-[22px]" />
                            <IconLock class="absolute right-1.5 top-1.5 h-3 w-3 text-ivt-ink-soft/50" />
                        </span>
                        <!-- Phones drop a panel from the top; desktop keeps the page. -->
                        <button type="button" aria-label="Notificări" aria-haspopup="dialog" class="icon-btn pressable relative flex lg:hidden" @click="notificationsOpen = true">
                            <IconBell class="h-[22px] w-[22px]" />
                            <span v-if="unreadNotifications" class="badge">{{ badge(unreadNotifications) }}</span>
                        </button>
                        <Link :href="route('notifications.index')" title="Notificări" aria-label="Notificări" class="icon-btn pressable relative !hidden lg:!flex">
                            <IconBell class="h-[22px] w-[22px]" />
                            <span v-if="unreadNotifications" class="badge">{{ badge(unreadNotifications) }}</span>
                        </Link>

                        <div class="relative ml-1 hidden lg:block">
                            <button
                                type="button"
                                title="Contul meu"
                                aria-haspopup="true"
                                :aria-expanded="accountMenuOpen"
                                @click="accountMenuOpen = !accountMenuOpen"
                                class="flex h-10 items-center gap-1.5 rounded-full border border-ivt-line bg-white py-1 pl-1 pr-2.5 transition-all duration-200 hover:border-primary/30 hover:shadow-sm"
                                :class="{ 'border-primary/40 shadow-sm': accountMenuOpen }"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-ivt-ink-2 to-ivt-ink text-xs font-semibold text-ivt-on-dark">
                                    {{ initials(user.name) }}
                                </span>
                                <IconCaretDown class="h-4 w-4 text-ivt-ink-soft transition-transform duration-200" :class="{ 'rotate-180': accountMenuOpen }" />
                            </button>

                            <div v-if="accountMenuOpen" class="fixed inset-0 z-30" @click="closeAccountMenu" />

                            <transition
                                enter-active-class="transition ease-out duration-200"
                                enter-from-class="opacity-0 -translate-y-1 scale-[0.97]"
                                enter-to-class="opacity-100 translate-y-0 scale-100"
                                leave-active-class="transition ease-in duration-100"
                                leave-from-class="opacity-100 scale-100"
                                leave-to-class="opacity-0 scale-[0.97]"
                            >
                                <div
                                    v-if="accountMenuOpen"
                                    class="absolute right-0 z-40 mt-3 w-80 origin-top-right overflow-hidden rounded-3xl border border-ivt-line bg-white/95 shadow-ivt-deep backdrop-blur-xl"
                                >
                                    <div class="flex items-center gap-3 bg-gradient-to-br from-ivt-paper-2 to-white px-4 py-4">
                                        <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-gradient-to-br from-ivt-ink-2 to-ivt-ink text-sm font-semibold text-ivt-on-dark shadow-sm shadow-ivt-ink/30">
                                            {{ initials(user.name) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ivt-ink">{{ user.name }}</p>
                                            <p class="truncate text-xs text-ivt-ink-soft">{{ user.email }}</p>
                                        </div>
                                    </div>

                                    <nav class="flex flex-col gap-0.5 p-2">
                                        <Link :href="route('profile.show')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconUserCircle class="h-5 w-5" /></span>
                                            <span class="flex-1">Profil</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest && !page.props.auth.isProvider" :href="route('my-event.edit')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconSparkle class="h-5 w-5" /></span>
                                            <span class="flex-1">Evenimentul meu</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest && !page.props.auth.isProvider" :href="route('planning.checklist')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconCheckCircle class="h-5 w-5" /></span>
                                            <span class="flex-1">Organizare</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest" :href="route('quote-requests.index')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconClipboardList class="h-5 w-5" /></span>
                                            <span class="flex-1">Cererile mele</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link :href="route('favorites.index')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconHeart class="h-5 w-5" /></span>
                                            <span class="flex-1">Favorite</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest" :href="route('messages.index')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconChats class="h-5 w-5" /></span>
                                            <span class="flex-1">Mesajele mele</span>
                                            <span v-if="unreadMessages" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1.5 text-[11px] font-bold tabular-nums text-white">{{ badge(unreadMessages) }}</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link :href="route('notifications.index')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconBell class="h-5 w-5" /></span>
                                            <span class="flex-1">Notificări</span>
                                            <span v-if="unreadNotifications" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1.5 text-[11px] font-bold tabular-nums text-white">{{ badge(unreadNotifications) }}</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.saveSearch" :href="route('saved-searches.index')" class="menu-item group" @click="closeAccountMenu">
                                            <span class="menu-icon"><IconBookmark class="h-5 w-5" /></span>
                                            <span class="flex-1">Căutări salvate</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <PushNotificationToggle />
                                    </nav>

                                    <div class="border-t border-ivt-line p-2">
                                        <button type="button" @click="logout" class="group flex w-full items-center gap-3 rounded-2xl px-2.5 py-2 text-sm font-medium text-primary transition-colors duration-150 hover:bg-primary/10">
                                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors duration-150 group-hover:bg-primary/15">
                                                <IconSignOut class="h-5 w-5" />
                                            </span>
                                            Deconectare
                                        </button>
                                    </div>
                                </div>
                            </transition>
                        </div>
                    </template>

                    <template v-if="!user">
                        <Link href="/login" title="Intră în cont" aria-label="Intră în cont" class="icon-btn pressable flex lg:hidden">
                            <IconUserCircle class="h-[24px] w-[24px]" />
                        </Link>
                        <Link
                            href="/login"
                            class="pressable hidden rounded-full px-4 py-2 text-sm font-semibold text-ivt-ink transition-colors duration-150 hover:bg-ivt-paper-2 hover:text-primary lg:inline-flex"
                        >
                            Autentificare
                        </Link>
                    </template>

                    <Link
                        :href="postAdHref"
                        class="ml-1 hidden items-center gap-1.5 rounded-full bg-gradient-to-b from-ivt-ink-2 to-ivt-ink py-2.5 pl-3.5 pr-5 text-sm font-semibold text-ivt-paper shadow-[0_8px_20px_-10px_rgba(11,16,32,0.6)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_rgba(11,16,32,0.5)] lg:inline-flex"
                    >
                        <IconPlus class="h-4 w-4 stroke-[2.5]" />
                        Postează anunț
                    </Link>

                </div>
            </div>
        </div>

        <!-- Row 2: menu (desktop; mobile uses the bottom sheet) -->
        <div class="hidden border-t border-ivt-line lg:block">
            <nav class="mx-auto flex h-11 max-w-[1600px] items-stretch gap-1 px-4 text-[14px] font-medium text-ivt-ink-soft sm:px-6 lg:px-8">
                <Link
                    v-for="item in visibleNavLinks"
                    :key="item.label"
                    :href="item.href()"
                    class="relative flex items-center gap-2 px-3 transition-colors duration-150 after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:rounded-full after:transition-colors"
                    :class="item.current() ? 'text-primary after:bg-primary' : 'hover:text-ivt-ink hover:after:bg-ivt-line'"
                    :aria-current="item.current() ? 'page' : undefined"
                >
                    <component :is="item.icon" class="h-[18px] w-[18px]" />
                    {{ item.label }}
                </Link>

                <Link
                    v-if="!user"
                    href="/register"
                    class="pressable ml-auto flex items-center gap-2 self-center rounded-full bg-primary px-4 py-1.5 text-[13px] font-semibold text-white transition-opacity duration-150 hover:opacity-90"
                >
                    <IconStorefront class="h-4 w-4" />
                    Devino furnizor
                </Link>
            </nav>
        </div>

        <!-- Mobile menu -->
        <TransitionRoot as="template" :show="mobileMenuOpen">
            <Dialog as="div" class="relative z-50 lg:hidden" @close="mobileMenuOpen = false">
                <TransitionChild
                    as="template"
                    enter="ease-out duration-300" enter-from="opacity-0" enter-to="opacity-100"
                    leave="ease-in duration-200" leave-from="opacity-100" leave-to="opacity-0"
                >
                    <div class="fixed inset-0 bg-ivt-ink/30 backdrop-blur-sm" />
                </TransitionChild>

                <div class="fixed inset-0 flex items-end justify-center">
                    <TransitionChild
                        as="template"
                        enter="ease-[cubic-bezier(0.22,1,0.36,1)] duration-[400ms]" enter-from="translate-y-full" enter-to="translate-y-0"
                        leave="ease-in duration-200" leave-from="translate-y-0" leave-to="translate-y-full"
                    >
                        <DialogPanel
                            class="flex max-h-[92dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-[28px] bg-white font-invita shadow-ivt-deep"
                            :class="sheetDrag ? '' : 'transition-transform duration-300 ease-out'"
                            :style="sheetDrag ? { transform: `translateY(${sheetDrag}px)` } : undefined"
                        >
                            <div
                                class="flex-none cursor-grab touch-none pt-2.5"
                                @touchstart.passive="onSheetTouchStart"
                                @touchmove.passive="onSheetTouchMove"
                                @touchend="onSheetTouchEnd"
                                @touchcancel="onSheetTouchEnd"
                            >
                                <div class="mx-auto h-1.5 w-10 rounded-full bg-ivt-paper-3" />
                            </div>
                            <div class="flex flex-none items-center justify-between px-5 pb-3 pt-2">
                                <Logo />
                                <button
                                    type="button"
                                    aria-label="Închide meniul"
                                    @click="mobileMenuOpen = false"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft transition-colors hover:bg-ivt-paper-3 hover:text-ivt-ink"
                                >
                                    <IconX class="h-5 w-5" />
                                </button>
                            </div>

                            <div class="flex min-h-0 flex-1 flex-col gap-5 overflow-y-auto overscroll-contain px-4 pb-4">
                                <!-- Account card -->
                                <div v-if="user" class="rounded-3xl bg-gradient-to-br from-ivt-ink-2 to-ivt-ink p-4 text-ivt-on-dark">
                                    <Link :href="route('profile.show')" class="flex items-center gap-3">
                                        <span class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl bg-white/10 text-sm font-semibold ring-1 ring-white/15">
                                            {{ initials(user.name) }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-white">{{ user.name }}</p>
                                            <p class="truncate text-xs text-ivt-on-dark-dim">{{ user.email }}</p>
                                        </div>
                                        <IconCaretRight class="h-4 w-4 text-ivt-on-dark-dim" />
                                    </Link>

                                    <div class="mt-4 grid grid-cols-3 gap-2">
                                        <Link :href="route('favorites.index')" class="quick-action">
                                            <IconHeart class="h-5 w-5" />
                                            Favorite
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest" :href="route('messages.index')" class="quick-action relative">
                                            <IconChats class="h-5 w-5" />
                                            Mesaje
                                            <span v-if="unreadMessages" class="badge !ring-ivt-ink">{{ badge(unreadMessages) }}</span>
                                        </Link>
                                        <span v-else class="quick-action relative cursor-not-allowed opacity-50" title="În curând">
                                            <IconChats class="h-5 w-5" />
                                            Mesaje
                                            <IconLock class="absolute right-2 top-2 h-3 w-3" />
                                        </span>
                                        <Link :href="route('notifications.index')" class="quick-action relative">
                                            <IconBell class="h-5 w-5" />
                                            Notificări
                                            <span v-if="unreadNotifications" class="badge !ring-ivt-ink">{{ badge(unreadNotifications) }}</span>
                                        </Link>
                                    </div>
                                </div>

                                <!-- Main navigation -->
                                <div>
                                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-ivt-ink-faint">Explorează</p>
                                    <nav class="flex flex-col gap-0.5 text-[15px] font-medium text-ivt-ink">
                                        <template v-for="item in visibleNavLinks" :key="item.label">
                                            <component
                                                :is="item.current ? Link : 'a'"
                                                :href="item.href()"
                                                @click="mobileMenuOpen = false"
                                                class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition-colors duration-150"
                                                :class="item.current?.() ? 'bg-ivt-paper-2 text-primary' : 'hover:bg-ivt-paper-2'"
                                            >
                                                <span
                                                    class="flex h-9 w-9 flex-none items-center justify-center rounded-xl transition-colors"
                                                    :class="item.current?.() ? 'bg-white text-primary shadow-sm' : 'bg-ivt-paper-2 text-ivt-ink-soft group-hover:bg-white'"
                                                >
                                                    <component :is="item.icon" class="h-5 w-5" />
                                                </span>
                                                <span class="flex-1">{{ item.label }}</span>
                                                <IconCaretRight class="h-4 w-4 text-ivt-ink-faint" />
                                            </component>
                                        </template>
                                    </nav>
                                </div>

                                <!-- Account links -->
                                <div v-if="user">
                                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-ivt-ink-faint">Contul meu</p>
                                    <nav class="sheet-account flex flex-col gap-0.5">
                                        <Link v-if="can.submitQuoteRequest && !page.props.auth.isProvider" :href="route('my-event.edit')" class="menu-item group">
                                            <span class="menu-icon"><IconSparkle class="h-5 w-5" /></span>
                                            <span class="flex-1">Evenimentul meu</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest && !page.props.auth.isProvider" :href="route('planning.checklist')" class="menu-item group">
                                            <span class="menu-icon"><IconCheckCircle class="h-5 w-5" /></span>
                                            <span class="flex-1">Organizare</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.submitQuoteRequest" :href="route('quote-requests.index')" class="menu-item group">
                                            <span class="menu-icon"><IconClipboardList class="h-5 w-5" /></span>
                                            <span class="flex-1">Cererile mele</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <Link v-if="can.saveSearch" :href="route('saved-searches.index')" class="menu-item group">
                                            <span class="menu-icon"><IconBookmark class="h-5 w-5" /></span>
                                            <span class="flex-1">Căutări salvate</span>
                                            <IconCaretRight class="menu-chevron" />
                                        </Link>
                                        <PushNotificationToggle />
                                        <button type="button" @click="logout" class="group mt-1 flex w-full items-center gap-3 rounded-2xl px-2.5 py-2 text-left text-sm font-medium text-primary transition-colors duration-150 hover:bg-primary/10">
                                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-primary/10">
                                                <IconSignOut class="h-5 w-5" />
                                            </span>
                                            Deconectare
                                        </button>
                                    </nav>
                                </div>

                                <div class="flex flex-wrap justify-center gap-x-4 gap-y-2 text-xs text-ivt-ink-faint">
                                    <Link :href="route('terms.show')">Termeni și condiții</Link>
                                    <Link :href="route('policy.show')">Confidențialitate</Link>
                                    <a href="mailto:contact@eventhub.ro">Contact</a>
                                </div>
                            </div>

                            <div class="flex flex-none flex-col gap-2 border-t border-ivt-line p-4" style="padding-bottom: max(1rem, env(safe-area-inset-bottom))">
                                <Link
                                    :href="postAdHref"
                                    @click="mobileMenuOpen = false"
                                    class="flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-b from-ivt-ink-2 to-ivt-ink px-4 py-3 text-sm font-semibold text-ivt-paper shadow-[0_8px_20px_-10px_rgba(11,16,32,0.6)]"
                                >
                                    <IconPlus class="h-4 w-4 stroke-[2.5]" />
                                    Postează anunț
                                </Link>
                                <Link
                                    v-if="!user"
                                    href="/login"
                                    @click="mobileMenuOpen = false"
                                    class="block w-full rounded-full border border-ivt-line px-4 py-3 text-center text-sm font-semibold text-ivt-ink transition-colors hover:border-ivt-blue hover:text-primary"
                                >
                                    Autentificare
                                </Link>
                                <Link
                                    v-if="!user"
                                    href="/register"
                                    @click="mobileMenuOpen = false"
                                    class="flex w-full items-center justify-center gap-2 rounded-full bg-primary px-4 py-3 text-sm font-semibold text-white"
                                >
                                    <IconStorefront class="h-4 w-4" />
                                    Devino furnizor
                                </Link>
                            </div>
                        </DialogPanel>
                    </TransitionChild>
                </div>
            </Dialog>
        </TransitionRoot>

        <GlobalSearch v-model:show="searchOpen" />
        <NotificationsSheet v-model:show="notificationsOpen" />
    </header>

    <!-- Phones have no room for these in the app bar. Not sticky, so offsets under the bar stay as they are. -->
    <div v-if="hasEvents && !screen.immersive" class="flex items-center justify-between gap-2 bg-primary-deep px-4 pb-3 pt-1 font-invita sm:px-6 lg:hidden">
        <EventSwitcher />
        <template v-if="showAssistant">
            <button v-if="selectedEvent.plus" type="button" aria-haspopup="dialog" :class="assistantButton" @click="assistantOpen = true">
                <IconSparkle class="h-[18px] w-[18px] flex-none" /> Asistent
            </button>
            <Link v-else :href="route('planning.plus')" :class="assistantButton" aria-label="Asistent, disponibil cu Eveniment Plus">
                <IconLock class="h-4 w-4 flex-none" /> Asistent
            </Link>
        </template>
    </div>

    <AssistantPanel v-if="showAssistant && selectedEvent.plus" :key="selectedEvent.id" :open="assistantOpen" @close="assistantOpen = false" />
</template>

<style scoped>
.icon-btn {
    @apply h-10 w-10 items-center justify-center rounded-full text-ivt-ink-soft transition-colors duration-150 hover:bg-ivt-paper-2 hover:text-primary max-lg:text-white max-lg:hover:bg-white/10 max-lg:hover:text-white;
}
.badge {
    @apply absolute right-0.5 top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white max-lg:bg-ivt-accent-bright max-lg:text-ivt-accent-ink max-lg:ring-primary-deep;
}
.menu-item {
    @apply flex items-center gap-3 rounded-2xl px-2.5 py-2 text-sm font-medium text-ivt-ink-soft transition-colors duration-150 hover:bg-ivt-paper-2 hover:text-ivt-ink;
}
.menu-icon {
    @apply flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-ivt-ink-soft transition-colors duration-150 group-hover:bg-white group-hover:text-primary;
}
.menu-chevron {
    @apply h-4 w-4 -translate-x-1 text-ivt-ink-faint opacity-0 transition-all duration-150 group-hover:translate-x-0 group-hover:opacity-100;
}
.quick-action {
    @apply flex flex-col items-center gap-1.5 rounded-2xl bg-white/[0.07] px-2 py-3 text-xs font-medium text-ivt-on-dark ring-1 ring-white/10 transition-colors hover:bg-white/[0.12];
}
/* Phone menu: the account links read like the "Explorează" ones above them. */
.sheet-account .menu-item,
.sheet-account :deep(button) {
    @apply w-full px-3 py-2.5 text-left text-[15px] font-medium;
}
.sheet-account .menu-item,
.sheet-account :deep(button:not(.text-primary)) {
    @apply text-ivt-ink;
}
.sheet-account .menu-chevron {
    @apply translate-x-0 opacity-100;
}
</style>
