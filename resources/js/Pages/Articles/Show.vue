<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { IconArrowRight } from '@/icons';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';

defineProps({ article: Object, category: Object, related: Array, seo: Object });
</script>

<template>
    <Head :title="seo?.full_title ?? article.title" />

    <div class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <SiteHeader />

        <main class="mx-auto max-w-[1600px] px-4 pb-16 pt-6 sm:px-6 lg:px-8 lg:pb-24">
            <nav class="flex flex-wrap items-center gap-2 text-[13px] text-ivt-ink-faint" aria-label="Breadcrumb">
                <Link :href="route('home')" class="transition-colors hover:text-primary">Acasă</Link>
                <span aria-hidden="true" class="opacity-50">/</span>
                <Link :href="route('articles.index')" class="transition-colors hover:text-primary">Ghiduri</Link>
            </nav>

            <div class="mt-5 grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                <article class="min-w-0">
                    <h1 class="max-w-3xl text-balance font-display text-[32px] font-bold leading-[1.08] tracking-tight lg:text-[42px]">{{ article.title }}</h1>
                    <p class="mt-3 text-[13px] text-ivt-ink-faint">
                        {{ article.date }}<template v-if="article.updated"> · actualizat {{ article.updated }}</template> · {{ article.minutes }} min de citit
                    </p>
                    <p class="mt-5 max-w-3xl text-[17px] leading-relaxed text-ivt-ink-soft">{{ article.excerpt }}</p>

                    <nav v-if="article.toc.length > 2" class="mt-6 max-w-3xl rounded-2xl border border-ivt-line bg-white p-5" aria-label="Cuprins">
                        <p class="text-[12px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">Cuprins</p>
                        <ol class="mt-2 list-decimal space-y-1 pl-5 text-[14.5px]">
                            <li v-for="item in article.toc" :key="item.id"><a :href="`#${item.id}`" class="text-ivt-ink-soft hover:text-primary">{{ item.title }}</a></li>
                        </ol>
                    </nav>

                    <div class="prose prose-lg mt-8 max-w-3xl prose-headings:font-display prose-h2:scroll-mt-28 prose-a:text-primary" v-html="article.html" />
                </article>

                <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
                    <div v-if="category" class="rounded-3xl bg-brand p-6 text-white shadow-glow-primary">
                        <p class="font-display text-[20px] font-bold leading-snug">Caută {{ category.name }}?</p>
                        <p class="mt-1.5 text-[14px] text-white/85">Compară prețuri și recenzii reale și cere oferte gratuite.</p>
                        <Link :href="category.url" class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-primary">
                            Vezi furnizorii <IconArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                    <div v-else class="rounded-3xl bg-brand p-6 text-white shadow-glow-primary">
                        <p class="font-display text-[20px] font-bold leading-snug">Primești oferte fără să cauți</p>
                        <p class="mt-1.5 text-[14px] text-white/85">Descrie evenimentul o dată, iar furnizorii disponibili îți răspund.</p>
                        <Link :href="route('categories.index')" class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-primary">
                            Alege categoria <IconArrowRight class="h-4 w-4" />
                        </Link>
                    </div>

                    <div v-if="related.length" class="rounded-3xl border border-ivt-line bg-white p-5">
                        <p class="font-display text-[16px] font-bold">Citește și</p>
                        <ul class="mt-3 space-y-3">
                            <li v-for="item in related" :key="item.url">
                                <Link :href="item.url" class="text-[14.5px] font-semibold text-ivt-ink hover:text-primary">{{ item.title }}</Link>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </main>

        <SiteFooter />
    </div>
</template>
