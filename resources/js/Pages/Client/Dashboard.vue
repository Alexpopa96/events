<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import HomeBody from '@/Components/Home/Body.vue';

defineProps({
    categories: { type: Array, default: () => [] },
    counties: { type: Array, default: () => [] },
    listings: { type: Array, default: () => [] },
    favoriteListingIds: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ providers: 0, categories: 0, quoteRequests: 0 }) },
    quoteRequests: { type: Array, default: () => [] },
    personal: { type: Object, default: null },
});

const searchCategory = ref('');
const searchCountyId = ref('');

const submitSearch = () => {
    router.get(route('listings.index'), {
        category: searchCategory.value || undefined,
        county_ids: searchCountyId.value ? [searchCountyId.value] : undefined,
    });
};
</script>

<template>
    <ClientLayout title="Acasă" full-bleed>
        <HomeBody
            v-model:search-category="searchCategory"
            v-model:search-county-id="searchCountyId"
            :categories="categories"
            :counties="counties"
            :listings="listings"
            :favorite-listing-ids="favoriteListingIds"
            :stats="stats"
            :quote-requests="quoteRequests"
            :personal="personal"
            @search="submitSearch"
        />
    </ClientLayout>
</template>
