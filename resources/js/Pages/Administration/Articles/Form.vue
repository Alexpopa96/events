<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';
import { fieldClass } from '@/Composables/useFieldClasses';

const props = defineProps({ article: Object, categories: Array });

const editing = computed(() => Boolean(props.article));

const form = useForm({
    title: props.article?.title ?? '',
    slug: props.article?.slug ?? '',
    excerpt: props.article?.excerpt ?? '',
    body: props.article?.body ?? '',
    category_id: props.article?.category_id ?? '',
    status: props.article?.status ?? 'draft',
    published_at: props.article?.published_at ?? '',
});

const submit = () => {
    const data = form.transform((d) => ({ ...d, category_id: d.category_id || null, published_at: d.published_at || null }));

    if (editing.value) data.put(route('administration.articles.update', props.article.slug));
    else data.post(route('administration.articles.store'));
};
</script>

<template>
    <Head :title="editing ? 'Editează ghid' : 'Ghid nou'" />
    <Layout :title="editing ? 'Editează ghid' : 'Ghid nou'" :breadcrumbs="['Administrare', 'Ghiduri', editing ? 'Editează' : 'Nou']">
        <form class="max-w-4xl space-y-6" novalidate @submit.prevent="submit">
            <section class="space-y-4 rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7">
                <TextInput v-model="form.title" label="Titlu" :error="form.errors.title" placeholder="Cât costă un fotograf de nuntă în 2027?" />
                <TextareaInput v-model="form.excerpt" label="Rezumat (apare în Google și la share, max 300 caractere)" rows="3" :error="form.errors.excerpt" />
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-ivt-ink">Conținut</label>
                    <RichTextEditor v-model="form.body" headings placeholder="Folosește H2 pentru secțiuni (devin cuprins) și H3 pentru subsecțiuni…" />
                    <p v-if="form.errors.body" class="mt-1.5 text-sm text-danger-600" role="alert">{{ form.errors.body }}</p>
                </div>
            </section>

            <section class="grid gap-4 rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:grid-cols-2 sm:p-7">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-ivt-ink" for="article-category">Categorie asociată</label>
                    <select id="article-category" v-model="form.category_id" :class="fieldClass">
                        <option value="">Fără categorie</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <p class="mt-1.5 text-xs text-ivt-ink-faint">Ghidul trimite cititorii către pagina acestei categorii.</p>
                </div>
                <TextInput v-model="form.slug" label="Adresă (opțional)" placeholder="se generează din titlu" :error="form.errors.slug" />
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-ivt-ink" for="article-status">Stare</label>
                    <select id="article-status" v-model="form.status" :class="fieldClass">
                        <option value="draft">Ciornă</option>
                        <option value="published">Publicat</option>
                    </select>
                </div>
                <TextInput v-model="form.published_at" type="datetime-local" label="Data publicării (goală = acum)" :error="form.errors.published_at">
                </TextInput>
            </section>

            <div class="flex items-center justify-end gap-3">
                <Link :href="route('administration.articles.index')" class="text-sm font-semibold text-ivt-ink-soft hover:text-ivt-ink">Înapoi</Link>
                <button type="submit" :disabled="form.processing" class="rounded-full bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright disabled:opacity-50">
                    {{ form.processing ? 'Se salvează...' : 'Salvează' }}
                </button>
            </div>
        </form>
    </Layout>
</template>
