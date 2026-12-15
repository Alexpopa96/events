<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import NomenclatureList from '@/Components/Admin/NomenclatureList.vue';
import ProposalList from '@/Components/Admin/ProposalList.vue';

const props = defineProps({
    categories: { type: Array, required: true },
    eventTypes: { type: Array, required: true },
    // Sent only to whoever may approve them.
    categoryProposals: { type: Array, default: () => [] },
    eventTypeProposals: { type: Array, default: () => [] },
});

const tabs = [
    { key: 'categories', label: 'Categorii' },
    { key: 'eventTypes', label: 'Tipuri de evenimente' },
];
const pending = (key) => (key === 'categories' ? props.categoryProposals : props.eventTypeProposals).length;

// Kept in the URL hash, so a reload comes back to the same section.
const active = ref(typeof window !== 'undefined' && window.location.hash === '#eventTypes' ? 'eventTypes' : 'categories');

const select = (key) => {
    active.value = key;
    window.history.replaceState(window.history.state, '', `#${key}`);
};
</script>

<template>
    <Head title="Nomenclatoare" />
    <Layout title="Nomenclatoare" :breadcrumbs="['Administrare', 'Nomenclatoare']">
        <div class="space-y-5">
            <div class="flex flex-wrap gap-2" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="active === tab.key"
                    class="rounded-full px-5 py-2 text-sm font-semibold transition-colors"
                    :class="active === tab.key ? 'bg-primary text-white' : 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line hover:text-primary'"
                    @click="select(tab.key)"
                >
                    {{ tab.label }}
                    <span v-if="pending(tab.key)" class="ml-1.5 rounded-full bg-warning-50 px-2 py-0.5 text-xs text-ivt-ink">
                        {{ pending(tab.key) }} de aprobat
                    </span>
                </button>
            </div>

            <NomenclatureList
                v-show="active === 'categories'"
                title="Categorii"
                noun="categoria"
                add-label="Adaugă categorie"
                route-name="administration.nomenclatures.categories"
                has-description
                :items="categories"
            >
                <template #pending>
                    <ProposalList v-if="categoryProposals.length" route-name="administration.categories" :proposals="categoryProposals" />
                </template>
            </NomenclatureList>
            <NomenclatureList
                v-show="active === 'eventTypes'"
                title="Tipuri de evenimente"
                noun="tipul de eveniment"
                add-label="Adaugă tip de eveniment"
                route-name="administration.nomenclatures.event-types"
                :items="eventTypes"
            >
                <template #pending>
                    <ProposalList v-if="eventTypeProposals.length" route-name="administration.event-types" :proposals="eventTypeProposals" />
                </template>
            </NomenclatureList>
        </div>
    </Layout>
</template>
