<script setup>
import { IconDownloadSimple } from '@/icons';

/* The parts of a proposal beyond its total: what changed from the request, the price lines and the PDF. */
defineProps({
    offer: { type: Object, required: true },
    // Only the request's author and the provider may download it.
    pdf: { type: Boolean, default: true },
});

const lei = (value) => `${value.toLocaleString('ro-RO')} lei`;
</script>

<template>
    <div class="mt-3 space-y-3">
        <p v-if="offer.previous_price && offer.previous_price !== offer.price" class="text-[13px] font-semibold" :class="offer.price < offer.previous_price ? 'text-success-700' : 'text-warning-700'">
            {{ offer.price < offer.previous_price ? '↓ Preț redus' : '↑ Preț mărit' }} de la {{ lei(offer.previous_price) }}
        </p>

        <div v-if="offer.changes.length" class="rounded-2xl bg-primary/5 px-4 py-3 text-[13px]">
            <p class="font-semibold text-primary">Furnizorul propune altceva decât ai cerut</p>
            <p v-for="change in offer.changes" :key="change.label" class="mt-1 text-ivt-ink">
                <span class="text-ivt-ink-soft">{{ change.label }}:</span>
                <span v-if="change.from" class="ml-1 text-ivt-ink-faint line-through">{{ change.from }}</span>
                <span class="ml-1 font-semibold">{{ change.to }}</span>
            </p>
        </div>

        <ul v-if="offer.items.length" class="divide-y divide-ivt-line rounded-2xl border border-ivt-line px-4 text-[13px]">
            <li v-for="(item, index) in offer.items" :key="index" class="flex items-start justify-between gap-3 py-2.5">
                <span class="min-w-0 break-words text-ivt-ink">{{ item.name }} <span v-if="item.qty > 1" class="text-ivt-ink-faint">× {{ item.qty }}</span></span>
                <span class="flex-none font-semibold tabular-nums text-ivt-ink">{{ lei(item.qty * item.unit_price) }}</span>
            </li>
        </ul>

        <p v-if="offer.deposit !== null" class="rounded-2xl bg-ivt-paper-2 px-4 py-3 text-[13px] text-ivt-ink">
            <template v-if="offer.deposit">
                Avans la rezervare: <span class="font-semibold">{{ lei(offer.deposit) }}</span>
                <span class="text-ivt-ink-soft"> · rest {{ lei(offer.price - offer.deposit) }}</span>
                <span v-if="offer.deposit_paid" class="ml-1 font-semibold text-success-700">· Avans primit</span>
            </template>
            <template v-else>Fără avans la rezervare</template>
        </p>

        <a v-if="pdf" :href="route('offers.pdf', offer.id)" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-primary hover:underline">
            <IconDownloadSimple class="h-4 w-4" /> Descarcă PDF
        </a>
    </div>
</template>
