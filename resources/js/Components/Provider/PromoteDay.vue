<script setup>
import { computed, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { IconCalendarDays } from '@/icons';
import Card from '@/Components/Provider/Ui/Card.vue';
import Button from '@/Components/Provider/Ui/Button.vue';
import PromoteDayModal from '@/Components/Provider/PromoteDayModal.vue';

const props = defineProps({
    listingId: Number,
    listingTitle: String,
    // { price, simulated, bank, available, items }
    promotion: Object,
    // The free day picked in the calendar, when exactly one is picked.
    day: { type: String, default: null },
    busyDates: { type: Array, default: () => [] },
    today: String,
});

const picking = ref(false);
const initialDay = ref(null);

// Arriving from a reminder email, the picker opens on the day it was about.
onMounted(() => {
    if (props.promotion.open_day && props.promotion.available) {
        initialDay.value = props.promotion.open_day;
        picking.value = true;
    }
});

const openPicker = () => {
    initialDay.value = props.day;
    picking.value = true;
};

const setReminders = (enabled) => router.put(route('provider.promotions.reminders'), { enabled }, { preserveScroll: true });

const promotedDates = computed(() => props.promotion.items
    .filter((item) => item.listing_id === props.listingId)
    .map((item) => item.date));

const cancel = (item) => router.delete(route('provider.promotions.destroy', item.id), { preserveScroll: true });

const pending = computed(() => props.promotion.items.filter((item) => item.status === 'pending'));
const formatDate = (iso) => new Date(`${iso}T00:00:00`).toLocaleDateString('ro-RO', { day: 'numeric', month: 'long', year: 'numeric' });
const statsOf = (item) => [
    { label: 'Afișări', value: item.stats.impressions },
    { label: 'Persoane', value: item.stats.people },
    { label: 'Contactări', value: item.stats.contacts },
];
const money = (value) => `${value.toLocaleString('ro-RO')} lei`;
</script>

<template>
    <Card padded>
        <h3 class="font-display text-lg text-ivt-ink">Promovează o zi liberă</h3>
        <p class="mt-1 text-sm leading-relaxed text-ivt-ink-soft">
            Anunțul apare primul, marcat „Promovat”, la clienții care caută un furnizor liber în ziua aleasă. {{ money(promotion.price) }} pe zi, TVA inclus.
        </p>

        <Button v-if="promotion.available" class="mt-4" @click="openPicker">
            <IconCalendarDays class="h-4 w-4" /> Alege ziua
        </Button>
        <p v-else class="mt-4 rounded-xl bg-ivt-paper-2 px-3.5 py-2.5 text-sm text-ivt-ink-soft">Poți promova zile după ce anunțul este publicat.</p>

        <PromoteDayModal
            :show="picking"
            :listing-id="listingId"
            :listing-title="listingTitle"
            :price="promotion.price"
            :simulated="promotion.simulated"
            :busy-dates="busyDates"
            :promoted-dates="promotedDates"
            :day="initialDay"
            :today="today"
            @close="picking = false"
        />

        <p v-if="promotion.items.some((item) => item.status === 'active')" class="mt-4 text-xs text-ivt-ink-faint">
            Contactări: persoane care au văzut promovarea și apoi ți-au scris, au cerut ofertă sau au apăsat pe telefon, WhatsApp ori email.
        </p>

        <label class="mt-4 flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-ivt-paper-2/60 px-3.5 py-2.5">
            <span>
                <span class="block text-sm font-medium text-ivt-ink">Mementouri pentru zile libere</span>
                <span class="block text-xs text-ivt-ink-soft">Cel mult un email la două săptămâni.</span>
            </span>
            <input type="checkbox" :checked="promotion.reminders" class="h-5 w-5 flex-none rounded border-ivt-line text-primary focus:ring-primary" @change="setReminders($event.target.checked)" />
        </label>

        <div v-if="pending.length && !promotion.simulated" class="mt-4 rounded-xl bg-primary/5 px-3.5 py-3 text-sm text-ivt-ink">
            Plătește prin transfer către <span class="font-semibold">{{ promotion.bank.name }}</span><template v-if="promotion.bank.iban">, IBAN <span class="font-semibold tabular-nums">{{ promotion.bank.iban }}</span></template><template v-if="promotion.bank.bank"> ({{ promotion.bank.bank }})</template>. Trece referința în detaliile plății.
        </div>

        <ul v-if="promotion.items.length" class="mt-4 divide-y divide-ivt-line border-t border-ivt-line">
            <li v-for="item in promotion.items" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-3 last:pb-0">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ivt-ink">{{ formatDate(item.date) }}</p>
                    <p class="truncate text-xs text-ivt-ink-soft">{{ item.listing_title }} · {{ money(item.amount) }} · {{ item.reference }}</p>
                </div>
                <span v-if="item.status === 'active' && item.date < today" class="rounded-full bg-ivt-paper-2 px-2.5 py-1 text-xs font-semibold text-ivt-ink-soft">Încheiată</span>
                <span v-else-if="item.status === 'active'" class="rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-600">Activă</span>
                <div v-else class="flex items-center gap-2">
                    <span class="rounded-full bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-600">Așteaptă plata</span>
                    <Button variant="ghost" size="sm" @click="cancel(item)">Anulează</Button>
                </div>

                <dl v-if="item.status === 'active'" class="grid w-full grid-cols-3 gap-2">
                    <div v-for="stat in statsOf(item)" :key="stat.label" class="rounded-xl bg-ivt-paper-2/60 px-3 py-2">
                        <dt class="text-[11px] text-ivt-ink-soft">{{ stat.label }}</dt>
                        <dd class="font-display text-lg font-semibold tabular-nums text-ivt-ink">{{ stat.value }}</dd>
                    </div>
                </dl>
            </li>
        </ul>
    </Card>
</template>
