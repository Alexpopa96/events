<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import Button from '@/Components/Provider/Ui/Button.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import { IconCalendarBlank, IconCheckCircle, IconClock, IconEnvelope, IconMapPin, IconPhone, IconWallet } from '@/icons';

const props = defineProps({
    bookings: Array,
    period: String,
    counts: Object,
    totals: Object,
});

const tabs = [
    { key: 'upcoming', label: 'Viitoare' },
    { key: 'past', label: 'Trecute' },
];

const setPeriod = (period) => router.get(route('provider.bookings.index'), { period }, { preserveScroll: true, replace: true });

const lei = (value) => `${value.toLocaleString('ro-RO')} lei`;

const summary = computed(() => [
    { label: 'Valoare rezervată', value: lei(props.totals.value), icon: IconWallet },
    { label: 'Avans încasat', value: lei(props.totals.collected), icon: IconCheckCircle },
    { label: 'Avans de încasat', value: lei(props.totals.due), icon: IconClock },
]);

const day = (iso) => new Date(`${iso}T00:00:00`);
const dayNumber = (iso) => day(iso).getDate();
const month = (iso) => day(iso).toLocaleDateString('ro-RO', { month: 'short' });
const fullDate = (iso) => day(iso).toLocaleDateString('ro-RO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const busyId = ref(null);
const markDeposit = (booking, paid) => {
    busyId.value = booking.id;
    router.patch(route('provider.bookings.deposit', booking.id), { paid }, {
        preserveScroll: true,
        onFinish: () => { busyId.value = null; },
    });
};
</script>

<template>
    <ProviderLayout title="Rezervările mele">
        <div class="space-y-5">
            <!-- Totals of the upcoming bookings -->
            <div v-if="counts.upcoming" class="overflow-hidden rounded-3xl bg-brand p-4 text-white shadow-lg shadow-primary/20 sm:p-6">
                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div v-for="(item, index) in summary" :key="item.label" class="min-w-0 rounded-2xl bg-white/15 p-4 backdrop-blur" :class="index === 0 && 'col-span-2 sm:col-span-1'">
                        <dt class="flex items-center gap-1.5 text-xs font-semibold text-white/75">
                            <component :is="item.icon" class="h-4 w-4 flex-none" /> {{ item.label }}
                        </dt>
                        <dd class="mt-1.5 truncate font-display text-2xl tabular-nums sm:text-3xl">{{ item.value }}</dd>
                    </div>
                </dl>
            </div>

            <div class="flex gap-1 rounded-full bg-ivt-paper-2 p-1 sm:inline-flex" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="period === tab.key"
                    class="flex flex-1 items-center justify-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition-all duration-150"
                    :class="period === tab.key ? 'bg-white text-primary shadow-sm shadow-ivt-ink/10' : 'text-ivt-ink-soft hover:text-ivt-ink'"
                    @click="setPeriod(tab.key)"
                >
                    {{ tab.label }} <span class="tabular-nums opacity-60">{{ counts[tab.key] }}</span>
                </button>
            </div>

            <EmptyState
                v-if="!bookings.length"
                :icon="IconCalendarBlank"
                :title="period === 'past' ? 'Niciun eveniment trecut' : 'Nicio rezervare încă'"
                description="Când un client îți acceptă oferta, evenimentul apare aici."
            >
                <Button :href="route('provider.leads.index')">Vezi cererile clienților</Button>
            </EmptyState>

            <ul v-else class="grid gap-4 lg:grid-cols-2">
                <Card v-for="booking in bookings" :key="booking.id" as="li" class="flex flex-col p-5">
                    <div class="flex items-start gap-3">
                        <span class="flex h-14 w-14 flex-none flex-col items-center justify-center rounded-2xl bg-primary/10 text-primary">
                            <template v-if="booking.date">
                                <span class="font-display text-xl leading-none tabular-nums">{{ dayNumber(booking.date) }}</span>
                                <span class="text-[10px] font-bold uppercase">{{ month(booking.date) }}</span>
                            </template>
                            <IconCalendarBlank v-else class="h-6 w-6" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-semibold text-ivt-ink">{{ booking.client.name }}</p>
                            <p class="truncate text-xs text-ivt-ink-soft">{{ booking.title }}</p>
                            <p class="text-xs text-ivt-ink-soft">{{ booking.date ? fullDate(booking.date) : 'Dată nestabilită' }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ivt-ink-soft">
                        <span v-if="booking.location" class="inline-flex items-center gap-1"><IconMapPin class="h-3.5 w-3.5 text-primary" /> {{ booking.location }}</span>
                        <span v-if="booking.guest_count">{{ booking.guest_count }} invitați</span>
                        <span v-if="booking.listing" class="min-w-0 truncate">{{ booking.listing }}</span>
                    </div>

                    <dl class="mt-4 space-y-1.5 rounded-2xl bg-ivt-paper-2/70 px-4 py-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-ivt-ink-soft">Preț</dt><dd class="font-semibold tabular-nums text-ivt-ink">{{ lei(booking.price) }}</dd></div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ivt-ink-soft">Avans</dt>
                            <dd class="font-semibold tabular-nums text-ivt-ink">{{ booking.deposit === null ? 'Nestabilit' : booking.deposit ? lei(booking.deposit) : 'Fără avans' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-t border-ivt-line pt-1.5"><dt class="text-ivt-ink-soft">Rest de încasat</dt><dd class="font-display text-lg tabular-nums text-ivt-ink">{{ lei(booking.remaining) }}</dd></div>
                    </dl>

                    <div v-if="booking.deposit" class="mt-3">
                        <div v-if="booking.deposit_paid_at" class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-success-50 px-4 py-2.5">
                            <p class="inline-flex items-center gap-1.5 text-sm font-semibold text-success-700"><IconCheckCircle class="h-4 w-4" /> Avans primit · {{ booking.deposit_paid_at }}</p>
                            <Button variant="ghost" size="sm" :disabled="busyId === booking.id" @click="markDeposit(booking, false)">Anulează</Button>
                        </div>
                        <Button v-else block :loading="busyId === booking.id" @click="markDeposit(booking, true)">Am primit avansul</Button>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center gap-2 pt-4">
                        <Button v-if="booking.client.phone" variant="soft" size="sm" :href="`tel:${booking.client.phone}`"><IconPhone class="h-4 w-4" /> Sună</Button>
                        <Button v-if="booking.client.email" variant="soft" size="sm" :href="`mailto:${booking.client.email}`"><IconEnvelope class="h-4 w-4" /> Email</Button>
                        <Link :href="route('provider.leads.offer.create', booking.lead_id)" class="ml-auto text-xs font-semibold text-ivt-ink-soft hover:text-primary">Vezi oferta</Link>
                    </div>
                </Card>
            </ul>
        </div>
    </ProviderLayout>
</template>
