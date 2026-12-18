<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SiteHeader from '@/Components/SiteHeader.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import NotificationList from '@/Components/Notifications/List.vue';

defineProps({
    notifications: { type: Object, required: true },
});

// Providers live inside their own panel; everyone else gets the public site chrome.
const page = usePage();
const inProviderPanel = computed(() => !!page.props.providerNav);
</script>


<template>
    <ProviderLayout v-if="inProviderPanel" title="Notificări">
        <NotificationList :notifications="notifications" />
    </ProviderLayout>

    <div v-else class="overflow-x-clip bg-ivt-paper font-invita text-ivt-ink antialiased">
        <Head title="Notificări" />
        <SiteHeader />

        <main id="notificari" class="mx-auto max-w-[1600px] scroll-mt-24 px-3 pb-12 pt-4 sm:px-6 lg:px-8 lg:pt-8">
            <NotificationList :notifications="notifications" />
        </main>

        <SiteFooter />
    </div>
</template>
