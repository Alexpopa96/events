<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { IconCheck } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import NotificationList from '@/Components/Notifications/List.vue';

const props = defineProps({
    notifications: { type: Object, required: true },
});

// Providers live inside their own panel; everyone else gets the public site chrome.
const page = usePage();
const inProviderPanel = computed(() => !!page.props.providerNav);
const unreadCount = computed(() => page.props.unreadNotifications ?? 0);
const hasUnread = computed(() => unreadCount.value > 0 || props.notifications.data.some((item) => !item.read));

const readAll = () => {
    router.post(route('notifications.read-all'), {}, { preserveScroll: true });
};
</script>

<template>
    <ProviderLayout v-if="inProviderPanel" title="Notificări">
        <div class="mb-4 flex justify-end" v-if="hasUnread">
            <button
                type="button"
                class="rounded-full border border-ivt-line bg-white px-4 py-2 text-sm font-medium text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary"
                @click="readAll"
            >
                Marchează toate ca citite
            </button>
        </div>
        <NotificationList :notifications="notifications" />
    </ProviderLayout>

    <div v-else class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <Head title="Notificări" />
        <SiteHeader />

        <main>
            <!-- PAGE HERO -->
            <!-- Phones: plain title header, like the other account screens. -->
            <header class="px-3 pb-1 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto flex max-w-3xl items-end justify-between gap-3">
                    <div class="min-w-0 px-1">
                        <h1 class="font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Notificări</h1>
                        <p class="mt-1.5 text-[14px] text-ivt-ink-soft">
                            {{ notifications.total ? `${unreadCount} necitite din ${notifications.total}` : 'Nicio notificare încă' }}
                        </p>
                    </div>
                    <button v-if="hasUnread" type="button" class="pressable mb-0.5 flex h-10 flex-none items-center gap-1.5 rounded-full bg-primary/10 px-4 text-[13px] font-bold text-primary" @click="readAll">
                        <IconCheck class="h-4 w-4" stroke-width="2.5" /> Citite
                    </button>
                </div>
            </header>

            

            <section class="hidden lg:block relative z-30 pt-6">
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
                        <span class="text-ivt-ink-soft">Notificări</span>
                    </nav>

                    <div class="mt-5">
                        <h1 class="text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink sm:text-[44px] lg:text-[52px]">
                            Tot ce se întâmplă în cont,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">mereu la zi.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-4 max-w-[480px] text-[15.5px] leading-relaxed text-ivt-ink-soft">
                            Oferte noi de la furnizori, mesaje și actualizări despre cererile tale — toate într-un singur loc.
                        </p>

                    </div>
                </div>

            </section>

            <section id="notificari" class="mx-auto max-w-[1600px] scroll-mt-24 lg:scroll-mt-36 px-3 pb-10 pt-1 sm:px-6 sm:pb-12 lg:px-8 lg:pt-0">
                <NotificationList :notifications="notifications">
                    <template #actions>
                        <button v-if="hasUnread" type="button" class="btn-brand inline-flex flex-none rounded-2xl px-6 py-3 text-sm font-bold" @click="readAll">
                            <IconCheck class="h-4 w-4" stroke-width="2.5" />
                            Marchează toate ca citite
                        </button>
                    </template>
                </NotificationList>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
