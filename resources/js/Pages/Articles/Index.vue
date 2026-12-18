<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({ articles: Object, seo: Object });
</script>

<template>
    <Head :title="seo?.full_title ?? 'Ghiduri — EventsHub'" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main class="mx-auto max-w-[1600px] px-4 pb-16 pt-6 sm:px-6 lg:px-8 lg:pb-24">
            <nav class="flex items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                <span aria-hidden="true" class="opacity-50">/</span>
                <span class="text-ivt-ink-soft">Ghiduri</span>
            </nav>

            <h1 class="mt-4 text-balance font-display text-[32px] font-bold leading-[1.05] tracking-tight lg:text-[40px]">Ghiduri pentru evenimentul tău</h1>
            <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ivt-ink-soft">Sfaturi practice, bugete și checklist-uri ca să alegi furnizorii potriviți pentru nuntă, botez sau orice petrecere.</p>

            <div v-if="articles.data.length" class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <Link v-for="article in articles.data" :key="article.url" :href="article.url" class="group flex flex-col rounded-3xl border border-ivt-line bg-white p-6 shadow-ivt-soft transition-shadow hover:shadow-ivt-deep">
                    <p v-if="article.category" class="text-[11px] font-bold uppercase tracking-[0.1em] text-primary">{{ article.category }}</p>
                    <h2 class="mt-2 font-display text-[20px] font-bold leading-snug text-ivt-ink group-hover:text-primary">{{ article.title }}</h2>
                    <p class="mt-2 flex-1 text-[14px] leading-relaxed text-ivt-ink-soft">{{ article.excerpt }}</p>
                    <p class="mt-5 flex items-center justify-between text-[12.5px] text-ivt-ink-faint">
                        <span>{{ article.date }} · {{ article.minutes }} min de citit</span>
                        <IconArrowRight class="h-4 w-4 text-primary transition-transform group-hover:translate-x-0.5" />
                    </p>
                </Link>
            </div>
            <p v-else class="mt-10 rounded-2xl border border-dashed border-ivt-line bg-white px-5 py-12 text-center text-sm text-ivt-ink-soft">Ghidurile apar în curând.</p>

            <Pagination v-if="articles.last_page > 1" class="mt-10" :name="articles" :links="articles.links" />
        </main>

        <SiteFooter />
    </div>
</template>
