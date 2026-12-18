<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { IconPlus, IconPencil, IconTrash, IconArrowUpRight } from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';

defineProps({ articles: Array });

const destroy = (article) => {
    if (!window.confirm(`Ștergi ghidul „${article.title}"?`)) return;
    router.delete(route('administration.articles.destroy', article.slug), { preserveScroll: true });
};
</script>

<template>
    <Head title="Ghiduri" />
    <Layout title="Ghiduri" :breadcrumbs="['Administrare', 'Ghiduri']">
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-sm text-ivt-ink-soft">Articole publice la /ghiduri. Aduc trafic din căutări și trimit cititorii spre categoriile de furnizori.</p>
                <Link :href="route('administration.articles.create')" class="inline-flex items-center gap-1.5 rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright">
                    <IconPlus class="h-4 w-4" /> Ghid nou
                </Link>
            </div>

            <div v-if="!articles.length" class="rounded-2xl border border-dashed border-ivt-line bg-white px-5 py-12 text-center text-sm text-ivt-ink-soft">
                Niciun ghid încă. Scrie primul articol.
            </div>

            <ul v-else class="divide-y divide-ivt-line rounded-2xl border border-ivt-line bg-white">
                <li v-for="article in articles" :key="article.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <Link :href="route('administration.articles.edit', article.slug)" class="font-semibold text-ivt-ink hover:text-primary">{{ article.title }}</Link>
                        <p class="mt-0.5 text-xs text-ivt-ink-soft">
                            /ghiduri/{{ article.slug }}<template v-if="article.category"> · {{ article.category }}</template><template v-if="article.published_at"> · {{ article.published_at }}</template>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge :status="article.scheduled ? 'scheduled' : article.status" />
                        <a v-if="article.status === 'published' && !article.scheduled" :href="article.url" target="_blank" rel="noopener" class="rounded-lg p-2 text-ivt-ink-soft hover:bg-ivt-paper hover:text-primary" title="Deschide"><IconArrowUpRight class="h-4 w-4" /></a>
                        <Link :href="route('administration.articles.edit', article.slug)" class="rounded-lg p-2 text-ivt-ink-soft hover:bg-ivt-paper hover:text-primary" title="Editează"><IconPencil class="h-4 w-4" /></Link>
                        <button type="button" class="rounded-lg p-2 text-ivt-ink-soft hover:bg-danger-50 hover:text-danger-600" title="Șterge" @click="destroy(article)"><IconTrash class="h-4 w-4" /></button>
                    </div>
                </li>
            </ul>
        </div>
    </Layout>
</template>
