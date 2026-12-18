<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { IconBookmark, IconTrash, IconMagnifyingGlass, IconArrowRight, IconPlus, IconMapPin, IconCalendarBlank, IconMoney, IconStar, IconSparkle, IconTag } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    savedSearches: { type: Array, default: () => [] },
});

const searches = ref(props.savedSearches);

const chipIcons = {
    q: IconMagnifyingGlass,
    category: IconTag,
    event: IconCalendarBlank,
    county: IconMapPin,
    price: IconMoney,
    rating: IconStar,
    featured: IconSparkle,
};

const searchToDelete = ref(null);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(route('saved-searches.destroy', searchToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            searches.value = searches.value.filter((s) => s.id !== searchToDelete.value.id);
        },
        onFinish: () => { deleting.value = false; searchToDelete.value = null; },
    });
};

const dialogOpen = (open) => { if (!open) searchToDelete.value = null; };
</script>

<template>
    <Head title="Căutări salvate" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main>
            <!-- Phones: plain title header, like the other account screens. -->
            <header class="px-3 pb-3 pt-5 sm:px-6 lg:hidden">
                <div class="mx-auto max-w-3xl">
                    <h1 class="px-1 font-display text-[30px] !font-extrabold leading-[1.05] tracking-tight text-ivt-ink">Căutări salvate</h1>
                    <p class="mt-1.5 px-1 text-[14px] text-ivt-ink-soft">
                        {{ searches.length ? `${searches.length} ${searches.length === 1 ? 'căutare salvată' : 'căutări salvate'} · te anunțăm pe email` : 'Te anunțăm pe email când apare un anunț potrivit' }}
                    </p>
                </div>
            </header>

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
                        <span class="text-ivt-ink-soft">Căutări salvate</span>
                    </nav>

                    <div class="mt-3">
                        <p class="inline-flex items-center gap-2 rounded-full border border-ivt-line bg-white/80 py-1 pl-1.5 pr-3.5 text-[12.5px] font-semibold text-ivt-ink-soft shadow-sm backdrop-blur">
                            <span class="rounded-full bg-brand px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-wider text-white">{{ searches.length }}</span>
                            {{ searches.length === 1 ? 'căutare salvată' : 'căutări salvate' }}
                        </p>

                        <h1 class="mt-3 text-balance font-display text-[34px] font-bold leading-[1.05] tracking-tight text-ivt-ink lg:text-[38px]">
                            Tot ce cauți,
                            <span class="relative whitespace-nowrap">
                                <span class="text-gradient">mereu la îndemână.</span>
                                <svg class="absolute -bottom-2 left-0 h-3 w-full text-ivt-accent-bright" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M2 9 C 80 2, 200 2, 298 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-2 max-w-[520px] text-[14.5px] leading-relaxed text-ivt-ink-soft">
                            Te anunțăm pe email când apare un anunț potrivit filtrelor tale salvate.
                        </p>

                    </div>
                </div>
            </section>

            <section id="cautari" class="scroll-mt-24 lg:scroll-mt-36 pb-10 pt-1 sm:pb-12 lg:pt-0">
                <div class="mx-auto max-w-[1600px] px-3 sm:px-6 lg:px-8">
                    <div class="mb-6 hidden items-center justify-between gap-4 lg:flex">
                        <p class="text-[15px] font-semibold text-ivt-ink-soft">
                            {{ searches.length }} {{ searches.length === 1 ? 'căutare salvată' : 'căutări salvate' }}
                        </p>
                        <Link :href="route('listings.index')" class="btn-brand inline-flex flex-none rounded-2xl px-6 py-3 text-sm font-bold">
                            <IconMagnifyingGlass class="h-4 w-4" stroke-width="2.5" />
                            Caută anunțuri
                        </Link>
                    </div>
                    <div v-if="!searches.length" class="flex flex-col items-center justify-center px-6 py-12 text-center max-lg:pb-8 max-lg:pt-4 lg:pb-24 lg:pt-8">
                        <div class="relative mb-2 flex h-32 w-32 items-center justify-center" aria-hidden="true">
                            <span class="absolute inset-0 rounded-full bg-gradient-to-br from-primary/20 to-ivt-blue/20 blur-xl" />
                            <span class="absolute inset-3 rounded-full border border-primary/15 bg-white/60" />
                            <span class="absolute inset-7 rounded-full bg-gradient-to-br from-primary-bright to-primary shadow-glow-primary" />
                            <IconBookmark class="relative h-9 w-9 text-white" />
                        </div>
                        <p class="mt-3 font-display text-[24px] !font-bold tracking-tight text-ivt-ink sm:text-[28px]">Nicio căutare salvată încă</p>
                        <p class="mt-2 max-w-[19rem] text-[14.5px] leading-relaxed text-ivt-ink-soft sm:max-w-md sm:text-[15.5px]">Din pagina de anunțuri, aplică filtrele care te interesează și apasă „Salvează această căutare”.</p>
                        <Link :href="route('listings.index')" class="pressable mt-7 inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-b from-primary-bright to-primary px-7 py-3.5 text-sm font-bold text-white shadow-[0_14px_28px_-12px_rgba(90,24,214,0.55)] max-lg:h-12 max-lg:w-full max-lg:max-w-xs max-lg:text-[15px]">
                            <IconMagnifyingGlass class="h-4 w-4" /> Caută anunțuri
                        </Link>
                    </div>

                    <ul v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4">
                        <li v-for="search in searches" :key="search.id" class="flex min-w-0 flex-col rounded-[24px] bg-white p-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-accent-bright text-ivt-accent-ink">
                                    <component :is="search.category_slug ? categoryIcon(search.category_slug) : IconBookmark" class="h-6 w-6" stroke-width="1.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="line-clamp-2 break-words font-display text-[16px] !font-extrabold leading-tight text-ivt-ink lg:text-[17px]">{{ search.name }}</h2>
                                    <p class="mt-0.5 text-[12px] text-ivt-ink-faint">Salvată {{ search.created_at }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="flex h-11 w-11 flex-none items-center justify-center rounded-full text-ivt-ink-faint transition-colors hover:bg-danger-50 hover:text-danger-600"
                                    :aria-label="`Șterge căutarea ${search.name}`"
                                    title="Șterge"
                                    @click="searchToDelete = search"
                                >
                                    <IconTrash class="h-[18px] w-[18px]" />
                                </button>
                            </div>

                            <ul class="mb-4 mt-4 flex flex-wrap gap-1.5">
                                <li v-for="(chip, index) in search.chips" :key="index" class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-semibold text-ivt-ink">
                                    <component :is="chipIcons[chip.kind]" class="h-3.5 w-3.5 flex-none text-ivt-ink-faint" />
                                    <span class="truncate">{{ chip.label }}</span>
                                </li>
                                <li v-if="!search.chips.length" class="rounded-full bg-ivt-paper-2 px-3 py-1.5 text-[12.5px] font-semibold text-ivt-ink">Toate anunțurile</li>
                            </ul>

                            <Link
                                :href="route('listings.index', search.query)"
                                class="pressable mt-auto flex h-11 items-center justify-center gap-2 rounded-[18px] bg-primary text-[14px] font-bold text-white transition-shadow hover:shadow-glow-primary"
                            >
                                Vezi anunțurile <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                            </Link>
                        </li>

                        <li>
                            <Link :href="route('listings.index')" class="pressable flex h-full min-h-[96px] flex-col items-center justify-center gap-2 rounded-[24px] bg-ivt-paper-2 p-4 text-center text-[14px] font-bold text-ivt-ink-soft transition-colors hover:bg-primary/10 hover:text-primary">
                                <IconPlus class="h-6 w-6" /> Căutare nouă
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>
        </main>

        <SiteFooter />

        <ConfirmDialog
            :show="!!searchToDelete"
            @update:show="dialogOpen"
            title="Ștergi căutarea salvată?"
            :message="searchToDelete ? `Nu mai primești alerte pentru „${searchToDelete.name}”.` : ''"
            confirm-label="Șterge"
            :processing="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
