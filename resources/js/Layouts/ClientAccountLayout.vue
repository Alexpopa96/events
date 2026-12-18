<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    IconCaretRight,
    IconClipboardList, IconSparkle, IconCheckCircle,
    IconHeart,
    IconChats,
    IconBell,
    IconSettings,
    IconLock,
} from '@/icons';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import AppHero from '@/Components/App/AppHero.vue';

const props = defineProps({
    title: { type: String, required: true },
    active: { type: String, default: '' },
    // Set to false for pages (e.g. messages) that should use the full width without the account menu.
    sidebar: { type: Boolean, default: true },
    // Set to false to drop the breadcrumb/hero banner above the content.
    hero: { type: Boolean, default: true },
    // Moves the account menu into the hero as a horizontal bar and drops the sidebar.
    topMenu: { type: Boolean, default: false },
    // Phones: show the profile header; screens like the inbox turn it off.
    mobileHero: { type: Boolean, default: true },
});

const showSidebar = computed(() => props.sidebar && !props.topMenu);

const page = usePage();
const user = computed(() => page.props.auth.user);
const unreadMessages = computed(() => page.props.unreadMessages ?? 0);

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const firstName = computed(() => (user.value?.name || '').split(' ')[0]);

// Items without an `href` don't have a page built for them yet — they're
// shown for layout fidelity but intentionally do nothing when clicked.
const navItems = [
    { key: 'event', label: 'Evenimentul meu', icon: IconSparkle, href: route('my-event.edit') },
    { key: 'planning', label: 'Organizare', icon: IconCheckCircle, href: route('planning.checklist') },
    { key: 'requests', label: 'Cererile mele', icon: IconClipboardList, href: route('quote-requests.index') },
    { key: 'favorites', label: 'Favorite', icon: IconHeart, href: route('favorites.index') },
    { key: 'messages', label: 'Mesajele mele', icon: IconChats, href: route('messages.index') },
    { key: 'notifications', label: 'Notificări', icon: IconBell, href: route('notifications.index') },
    { key: 'settings', label: 'Setări cont', icon: IconSettings, href: route('profile.show') },
];

</script>

<template>
    <ClientLayout :title="title" full-bleed>
        <!-- Account hero with the account menu built in (replaces the sidebar) -->
        <AppHero v-if="hero && topMenu && mobileHero">
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 flex-none items-center justify-center rounded-[22px] bg-white text-lg font-bold text-primary shadow-ivt-deep">{{ initials(user?.name) }}</span>
                <div class="min-w-0">
                    <h1 class="truncate font-display text-[26px] font-bold leading-tight text-white">Bună, {{ firstName }}!</h1>
                    <p class="truncate text-[13px] text-white/70">{{ user?.email }}</p>
                </div>
            </div>
        </AppHero>

        <section v-if="hero && topMenu" class="relative z-30 hidden pt-4 lg:block">
            <div class="pointer-events-none absolute inset-0 overflow-hidden [mask-image:linear-gradient(to_bottom,#000_55%,transparent)]">
                <div class="absolute -left-40 -top-40 h-[520px] w-[520px] rounded-full bg-primary/15 blur-3xl animate-float-slow" />
                <div class="absolute -right-32 top-10 h-[460px] w-[460px] rounded-full bg-ivt-blue/15 blur-3xl animate-float-slower" />
                <div class="absolute bottom-0 left-1/3 h-[320px] w-[320px] rounded-full bg-ivt-accent-bright/15 blur-3xl animate-float-slower" />
                <div
                    class="absolute inset-0 opacity-[0.35]"
                    style="background-image: radial-gradient(rgba(11,16,32,0.12) 1px, transparent 1px); background-size: 22px 22px; mask-image: radial-gradient(ellipse 70% 60% at 30% 30%, #000 30%, transparent 75%);"
                />
            </div>

            <div class="relative mx-auto max-w-[1600px] px-6 pb-2 lg:px-8 lg:pb-2">
                <nav class="flex items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                    <Link href="/" class="transition-colors hover:text-primary">Acasă</Link>
                    <span aria-hidden="true" class="opacity-50">/</span>
                    <Link :href="route('profile.show')" class="transition-colors hover:text-primary">Contul meu</Link>
                    <span aria-hidden="true" class="opacity-50">/</span>
                    <span class="text-ivt-ink-soft">{{ title }}</span>
                </nav>

                <div class="mt-3">
                    <!-- Pages can swap the copy; the default fits the settings page -->
                    <slot name="heading">
                        <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 px-3.5 py-1 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                            Contul meu · {{ title }}
                        </p>
                        <h1 class="mt-3 text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">
                            Bună, {{ firstName }}!
                            <span class="text-gradient">Contul tău, sub control.</span>
                        </h1>
                        <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">
                            Actualizează-ți datele, parola și securitatea contului — totul dintr-un singur loc.
                        </p>
                    </slot>
                </div>
            </div>

        </section>

        <div v-else-if="hero" class="relative overflow-hidden bg-gradient-to-br from-primary/5 via-white to-primary/5 py-7 sm:py-9">
            <div class="pointer-events-none absolute -right-12 -top-16 h-64 w-64 rounded-full bg-primary/10 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 h-64 w-64 rounded-full bg-primary/10 blur-3xl" />

            <div class="relative mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-8">
                <nav class="mb-5 flex items-center gap-1.5 text-sm text-ivt-ink-soft">
                    <Link href="/" class="transition-colors hover:text-primary-bright">Acasă</Link>
                    <IconCaretRight class="h-3.5 w-3.5 text-ivt-ink-soft/50" />
                    <span>Contul meu</span>
                    <IconCaretRight class="h-3.5 w-3.5 text-ivt-ink-soft/50" />
                    <span class="font-medium text-ivt-ink">{{ title }}</span>
                </nav>

                <slot name="hero" />
            </div>
        </div>

        <div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8 lg:py-5">
            <div v-if="$slots.stats" class="mb-6">
                <slot name="stats" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <aside v-if="showSidebar" class="lg:col-span-3">
                    <div class="space-y-4 lg:sticky lg:top-32">
                        <div class="overflow-hidden rounded-2xl border border-ivt-line bg-white shadow-[0_2px_12px_rgba(11,16,32,0.08)]">
                            <div class="h-14 bg-gradient-to-r from-primary to-primary-bright" />
                            <div class="-mt-8 px-5 pb-5">
                                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary-bright text-lg font-semibold text-white shadow-md shadow-primary/30 ring-4 ring-white">
                                    {{ initials(user?.name) }}
                                </span>
                                <p class="mt-3 truncate text-sm font-semibold text-ivt-ink">{{ user?.name }}</p>
                                <p class="truncate text-xs text-ivt-ink-soft">{{ user?.email }}</p>
                                <span class="mt-2.5 inline-flex cursor-not-allowed items-center gap-1 text-xs font-semibold text-primary-bright/70" title="În curând">
                                    Editează profil
                                    <IconLock class="h-3 w-3" />
                                </span>
                            </div>
                        </div>

                        <nav class="rounded-2xl border border-ivt-line bg-white p-2 shadow-[0_2px_12px_rgba(11,16,32,0.08)]">
                            <div class="space-y-1">
                                <template v-for="item in navItems" :key="item.key">
                                    <Link
                                        v-if="item.href"
                                        :href="item.href"
                                        class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition-all duration-200 ease-out"
                                        :class="active === item.key
                                            ? 'bg-primary text-white shadow-md shadow-primary/25'
                                            : 'text-ivt-ink-soft hover:-translate-y-px hover:bg-primary/5 hover:text-primary-bright hover:shadow-[0_4px_12px_rgba(11,16,32,0.10)]'"
                                    >
                                        <span
                                            class="flex h-8 w-8 flex-none items-center justify-center rounded-xl transition-all duration-200 ease-out group-hover:scale-110"
                                            :class="active === item.key ? 'bg-white/15' : 'bg-ivt-paper group-hover:bg-white group-hover:shadow-[0_2px_6px_rgba(11,16,32,0.12)]'"
                                        >
                                            <component :is="item.icon" class="h-4 w-4" />
                                        </span>
                                        {{ item.label }}
                                        <span
                                            v-if="item.key === 'messages' && unreadMessages"
                                            class="ml-auto flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[11px] font-semibold"
                                            :class="active === item.key ? 'bg-white text-primary-bright' : 'bg-primary text-white'"
                                        >{{ unreadMessages > 99 ? '99+' : unreadMessages }}</span>
                                    </Link>
                                    <span
                                        v-else
                                        class="flex cursor-not-allowed items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium text-ivt-ink-soft/40"
                                        title="În curând"
                                    >
                                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-xl bg-ivt-paper/60">
                                            <component :is="item.icon" class="h-4 w-4" />
                                        </span>
                                        {{ item.label }}
                                        <IconLock class="ml-auto h-3.5 w-3.5" />
                                    </span>
                                </template>
                            </div>
                        </nav>
                    </div>
                </aside>

                <div :class="showSidebar ? 'lg:col-span-9' : 'lg:col-span-12'">
                    <div class="grid grid-cols-1 gap-6" :class="$slots.aside ? 'xl:grid-cols-3' : ''">
                        <div :class="$slots.aside ? 'xl:col-span-2' : ''">
                            <slot />
                        </div>
                        <div v-if="$slots.aside" class="space-y-4">
                            <slot name="aside" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </ClientLayout>
</template>
