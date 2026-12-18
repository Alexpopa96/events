<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import OfferForm from '@/Components/Provider/OfferForm.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { offerStatusMeta } from '@/Composables/useOfferStatus';
import { IconArrowLeft, IconStorefront } from '@/icons';

const props = defineProps({ lead: { type: Object, required: true } });

const facts = computed(() => [
    ['Data', props.lead.event_date],
    ['Locație', [props.lead.city, props.lead.county].filter(Boolean).join(', ')],
    ['Invitați', props.lead.guest_count],
    ['Buget', props.lead.budget_range],
].filter(([, value]) => value));

const toWithdraw = ref(null);
const withdrawing = ref(false);
const dialogOpen = computed({
    get: () => !!toWithdraw.value,
    set: (open) => { if (!open) toWithdraw.value = null; },
});

const withdraw = () => {
    withdrawing.value = true;
    router.delete(route('provider.offers.destroy', toWithdraw.value.id), {
        preserveScroll: true,
        onFinish: () => { withdrawing.value = false; toWithdraw.value = null; },
    });
};
</script>

<template>
    <ProviderLayout title="Propunere">
        <div class="mx-auto max-w-6xl space-y-5">
            <!-- What the client asked for, kept apart from the proposal -->
            <header class="overflow-hidden rounded-3xl bg-brand p-5 text-white shadow-lg shadow-primary/20 sm:p-7">
                <Link
                    :href="lead.is_open ? route('provider.leads.index', { cerere: lead.id }) : route('provider.offers.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-white/80 hover:text-white"
                >
                    <IconArrowLeft class="h-4 w-4" /> {{ lead.is_open ? 'Înapoi la cerere' : 'Înapoi la oferte' }}
                </Link>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-display text-2xl">{{ lead.name }}</p>
                        <p class="text-sm text-white/75">{{ lead.category }} · cererea #{{ lead.id }}</p>
                    </div>
                    <span v-if="lead.offer" class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ivt-ink">
                        <component :is="offerStatusMeta[lead.offer.status].icon" class="h-3.5 w-3.5 text-primary" /> {{ offerStatusMeta[lead.offer.status].label }}
                    </span>
                </div>

                <dl v-if="facts.length" class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <div v-for="[label, value] in facts" :key="label" class="min-w-0 rounded-2xl bg-white/15 px-4 py-3 backdrop-blur">
                        <dt class="text-xs text-white/70">{{ label }}</dt>
                        <dd class="mt-0.5 break-words text-sm font-semibold">{{ value }}</dd>
                    </div>
                </dl>
            </header>

            <EmptyState
                v-if="!lead.offer && !lead.offer_listings.length"
                :icon="IconStorefront"
                title="Ai nevoie de un anunț publicat"
                :description="`Publică un anunț în categoria „${lead.category}” ca să poți trimite o ofertă.`"
            />
            <OfferForm v-else :lead="lead" @withdraw="toWithdraw = $event" />
        </div>

        <ConfirmDialog
            v-model:show="dialogOpen"
            title="Retragi oferta?"
            message="Clientul nu o va mai vedea. Poți trimite oricând o ofertă nouă."
            confirm-label="Retrage oferta"
            :processing="withdrawing"
            @confirm="withdraw"
        />
    </ProviderLayout>
</template>
