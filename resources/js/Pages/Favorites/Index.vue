<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight, IconHeart, IconMagnifyingGlass } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import ProviderCard from '@/Components/Providers/ProviderCard.vue';
import ListingCard from '@/Components/Listing/Card.vue';

const props = defineProps({
    favoriteProviders: { type: Array, default: () => [] },
    favoriteListings: { type: Array, default: () => [] },
});

const providers = ref(props.favoriteProviders);
const listings = ref(props.favoriteListings);

const tabs = computed(() => [
    { key: 'vendors', label: 'Furnizori salvați', count: providers.value.length, dot: 'bg-primary' },
    { key: 'listings', label: 'Anunțuri salvate', count: listings.value.length, dot: 'bg-ivt-blue' },
]);
const activeTab = ref('vendors');
const currentTab = computed(() => tabs.value.find((tab) => tab.key === activeTab.value) ?? tabs.value[0]);
const totalSaved = computed(() => providers.value.length + listings.value.length);

const onProviderToggled = ({ id, favorited }) => {
    if (!favorited) {
        providers.value = providers.value.filter((item) => item.id !== id);
    }
};

const onListingToggled = ({ id, favorited }) => {
    if (!favorited) {
        listings.value = listings.value.filter((item) => item.id !== id);
    }
};
</script>

<template>
    <Head title="Favorite" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- PAGE HERO -->
            <!-- Phones: title, then tabs that stay under the app bar while scrolling. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Favorite</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">
                        {{ totalSaved ? `${providers.length} furnizori și ${listings.length} anunțuri salvate` : 'Salvează furnizori și anunțuri ca să le găsești ușor' }}
                    </p>
                </div>
            </header>

            <div class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/90 px-3 pb-2.5 pt-2 shadow-[0_8px_16px_-14px_rgba(11,16,32,0.35)] backdrop-blur-xl sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <div class="grid grid-cols-2 gap-1 rounded-full bg-ivt-paper-3 p-1" role="tablist">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.key"
                            class="pressable flex min-w-0 items-center justify-center gap-2 rounded-full px-3 py-2.5 text-[13px] font-semibold transition-all"
                            :class="activeTab === tab.key ? 'bg-white text-primary shadow-ivt-soft' : 'text-ivt-ink-soft'"
                            @click="activeTab = tab.key"
                        >
                            <span class="truncate">{{ tab.label }}</span>
                            <span class="tabular-nums opacity-60">{{ tab.count }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <section class="hidden lg:block relative z-30 pt-4">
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
                        <span class="text-ivt-ink-soft">Favorite</span>
                    </nav>

                    <div class="mt-3">
                        <h1 class="text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">
                            Tot ce ți-a plăcut,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">la un click distanță.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">
                            Furnizorii și anunțurile pe care le-ai salvat, ca să le compari mai ușor și să revii la ele oricând.
                        </p>

                    </div>
                </div>

            </section>

            <section id="favorite" class="scroll-mt-24 lg:scroll-mt-36 pb-10 pt-5 sm:pb-12 lg:pt-0">
                <div class="mx-auto max-w-[1600px] px-3 sm:px-6 lg:px-8">
                    <div class="mb-6 hidden items-center justify-between gap-4 lg:flex">
                    <div class="grid w-full max-w-md grid-cols-2 gap-1 rounded-full bg-ivt-paper-3 p-1" role="tablist">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.key"
                            class="pressable flex min-w-0 items-center justify-center gap-2 rounded-full px-4 py-2.5 text-[13.5px] font-semibold transition-all"
                            :class="activeTab === tab.key ? 'bg-white text-primary shadow-ivt-soft' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                            @click="activeTab = tab.key"
                        >
                            <span class="truncate">{{ tab.label }}</span>
                            <span class="tabular-nums opacity-60">{{ tab.count }}</span>
                        </button>
                    </div>
                    <Link :href="route('providers.index')" class="btn-brand inline-flex flex-none rounded-2xl px-6 py-3 text-sm font-bold">
                        Descoperă furnizori
                        <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                    </Link>
                    </div>

                    <!-- VENDORS PANEL -->
                    <div v-show="activeTab === 'vendors'">
                        <TransitionGroup
                            v-if="providers.length"
                            tag="div"
                            class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4 lg:grid-cols-5"
                            enter-active-class="transition duration-300 ease-out"
                            enter-from-class="opacity-0 scale-95"
                            leave-active-class="transition duration-300 ease-in absolute"
                            leave-to-class="opacity-0 scale-95"
                        >
                            <ProviderCard
                                v-for="item in providers"
                                :key="item.id"
                                :provider="item"
                                :favorited="true"
                                poster
                                @favorite-toggled="onProviderToggled"
                            />
                        </TransitionGroup>

                        <div v-else class="flex flex-col items-center justify-center px-6 py-12 text-center max-lg:pb-8 max-lg:pt-4 lg:pb-24 lg:pt-8">
                            <div class="relative mb-2 flex h-32 w-32 items-center justify-center" aria-hidden="true">
                                <span class="absolute inset-0 rounded-full bg-gradient-to-br from-primary/20 to-ivt-blue/20 blur-xl" />
                                <span class="absolute inset-3 rounded-full border border-primary/15 bg-white/60" />
                                <span class="absolute inset-7 rounded-full bg-gradient-to-br from-primary-bright to-primary shadow-glow-primary" />
                                <IconHeart class="relative h-9 w-9 text-white" />
                            </div>
                            <p class="mt-3 font-display text-[24px] !font-bold tracking-tight text-ivt-ink sm:text-[28px]">Niciun furnizor salvat</p>
                            <p class="mt-2 max-w-[19rem] text-[14.5px] leading-relaxed text-ivt-ink-soft sm:max-w-md sm:text-[15.5px]">Apasă pe inimioară pe cardul unui furnizor ca să îl adaugi aici.</p>
                            <Link :href="route('providers.index')" class="pressable mt-7 inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-b from-primary-bright to-primary px-7 py-3.5 text-sm font-bold text-white shadow-[0_14px_28px_-12px_rgba(90,24,214,0.55)] max-lg:h-12 max-lg:w-full max-lg:max-w-xs max-lg:text-[15px]">
                                <IconMagnifyingGlass class="h-4 w-4" /> Răsfoiește furnizorii
                            </Link>
                        </div>
                    </div>

                    <!-- LISTINGS PANEL -->
                    <div v-show="activeTab === 'listings'">
                        <TransitionGroup
                            v-if="listings.length"
                            tag="div"
                            class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4 lg:grid-cols-5"
                            enter-active-class="transition duration-300 ease-out"
                            enter-from-class="opacity-0 scale-95"
                            leave-active-class="transition duration-300 ease-in absolute"
                            leave-to-class="opacity-0 scale-95"
                        >
                            <ListingCard
                                v-for="item in listings"
                                :key="item.id"
                                :listing="item"
                                :favorited="true"
                                @favorite-toggled="onListingToggled"
                            />
                        </TransitionGroup>

                        <div v-else class="flex flex-col items-center justify-center px-6 py-12 text-center max-lg:pb-8 max-lg:pt-4 lg:pb-24 lg:pt-8">
                            <div class="relative mb-2 flex h-32 w-32 items-center justify-center" aria-hidden="true">
                                <span class="absolute inset-0 rounded-full bg-gradient-to-br from-primary/20 to-ivt-blue/20 blur-xl" />
                                <span class="absolute inset-3 rounded-full border border-primary/15 bg-white/60" />
                                <span class="absolute inset-7 rounded-full bg-gradient-to-br from-primary-bright to-primary shadow-glow-primary" />
                                <IconHeart class="relative h-9 w-9 text-white" />
                            </div>
                            <p class="mt-3 font-display text-[24px] !font-bold tracking-tight text-ivt-ink sm:text-[28px]">Niciun anunț salvat</p>
                            <p class="mt-2 max-w-[19rem] text-[14.5px] leading-relaxed text-ivt-ink-soft sm:max-w-md sm:text-[15.5px]">Apasă pe inimioară pe un anunț ca să îl adaugi aici.</p>
                            <Link :href="route('listings.index')" class="pressable mt-7 inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-b from-primary-bright to-primary px-7 py-3.5 text-sm font-bold text-white shadow-[0_14px_28px_-12px_rgba(90,24,214,0.55)] max-lg:h-12 max-lg:w-full max-lg:max-w-xs max-lg:text-[15px]">
                                <IconMagnifyingGlass class="h-4 w-4" /> Răsfoiește anunțurile
                            </Link>
                        </div>
                    </div>

                </div>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
