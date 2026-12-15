<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    IconCalendarDays, IconMapPin, IconUsers, IconMoney, IconSparkle, IconUser, IconChats, IconTag, IconPencilSimple, IconCaretRight,
} from '@/icons';
import RichContent from '@/Components/RichContent.vue';

const props = defineProps({
    quoteRequest: { type: Object, required: true },
    // Every service of the package (the current request included), each with its own budget.
    services: { type: Array, default: () => [] },
    eventTypeLabel: { type: String, default: '' },
    // Phones show the headline card; on desktop the hero above already says it.
    headline: { type: Boolean, default: false },
});

const isPackage = computed(() => props.services.length > 1);
const location = computed(() => [props.quoteRequest.city, props.quoteRequest.county].filter(Boolean).join(', '));

const statusMeta = (status) => ({
    pending_review: { label: 'În așteptare', class: 'bg-warning-50 text-warning-700' },
    open: { label: 'Activă', class: 'bg-success-50 text-success-700' },
    rejected: { label: 'Respinsă', class: 'bg-danger-50 text-danger-700' },
    closed: { label: 'Închisă', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
}[status] ?? { label: status, class: 'bg-ivt-paper-2 text-ivt-ink-soft' });
</script>

<template>
    <div class="space-y-4">
        <!-- Headline -->
        <div v-if="headline" class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-primary-deep via-primary to-ivt-blue p-5 text-white">
            <span class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full bg-white/10" />
            <span class="pointer-events-none absolute -bottom-16 right-10 h-40 w-40 rounded-full bg-primary-bright/50 blur-2xl" />
            <div class="relative">
                <p class="text-[12px] font-bold uppercase tracking-[0.1em] text-white/75">{{ isPackage ? `Pachet · ${services.length} servicii` : quoteRequest.category }}</p>
                <p class="mt-1.5 break-words font-display text-[24px] !font-extrabold leading-tight">{{ quoteRequest.title }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span v-if="eventTypeLabel || quoteRequest.event_date" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconCalendarDays class="h-4 w-4" /> {{ [eventTypeLabel, quoteRequest.event_date].filter(Boolean).join(' · ') }}</span>
                    <span v-if="location" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconMapPin class="h-4 w-4" /> {{ location }}</span>
                    <span v-if="quoteRequest.guest_count" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold ring-1 ring-white/20"><IconUsers class="h-4 w-4" /> {{ quoteRequest.guest_count }} invitați</span>
                </div>
            </div>
        </div>

        <!-- Services + itemised budget -->
        <div class="rounded-[28px] bg-white p-4 ring-1 ring-ivt-line sm:p-6">
            <p class="flex items-center gap-2 px-1 text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">
                <IconMoney class="h-4 w-4" /> {{ isPackage ? 'Servicii și buget defalcat' : 'Serviciu și buget' }}
            </p>
            <ul class="mt-2 divide-y divide-ivt-line">
                <li v-for="service in services" :key="service.id">
                    <component
                        :is="service.id === quoteRequest.id ? 'div' : Link"
                        :href="service.id === quoteRequest.id ? undefined : route('quote-requests.show', service.id)"
                        class="flex items-center justify-between gap-3 px-1 py-3"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <span class="h-2 w-2 flex-none rounded-full" :class="service.id === quoteRequest.id ? 'bg-primary' : 'bg-ivt-line'" aria-hidden="true" />
                            <span class="truncate text-[15px] font-semibold text-ivt-ink">{{ service.category }}</span>
                            <span v-if="isPackage && service.status" class="hidden flex-none rounded-full px-2 py-0.5 text-[11px] font-bold sm:inline" :class="statusMeta(service.status).class">{{ statusMeta(service.status).label }}</span>
                        </span>
                        <span class="flex flex-none items-center gap-1.5">
                            <span class="rounded-full px-3 py-1 text-[13px] font-bold" :class="service.budget_range ? 'bg-ivt-accent-bright/30 text-ivt-accent-ink' : 'bg-ivt-paper-2 text-ivt-ink-faint'">{{ service.budget_range || 'Nespecificat' }}</span>
                            <IconCaretRight v-if="service.id !== quoteRequest.id" class="h-4 w-4 text-ivt-ink-faint" />
                        </span>
                    </component>
                </li>
            </ul>
        </div>

        <!-- Details -->
        <ul class="divide-y divide-ivt-line overflow-hidden rounded-[28px] bg-white ring-1 ring-ivt-line">
            <li v-if="!headline && (eventTypeLabel || quoteRequest.event_date)" class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconCalendarDays class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Eveniment</p>
                    <p class="mt-0.5 text-[15px] font-semibold text-ivt-ink">{{ [eventTypeLabel, quoteRequest.event_date].filter(Boolean).join(' · ') }}</p>
                </div>
            </li>
            <li v-if="!headline && location" class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconMapPin class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Locație</p>
                    <p class="mt-0.5 text-[15px] font-semibold text-ivt-ink">{{ location }}</p>
                </div>
            </li>
            <li v-if="!headline && quoteRequest.guest_count" class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconUsers class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Invitați</p>
                    <p class="mt-0.5 text-[15px] font-semibold text-ivt-ink">~{{ quoteRequest.guest_count }} persoane</p>
                </div>
            </li>
            <li v-if="quoteRequest.message" class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconTag class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Descriere</p>
                    <RichContent :html="quoteRequest.message" class="mt-1 text-[14.5px] leading-relaxed text-ivt-ink" />
                </div>
            </li>
            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconSparkle class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Preferințe</p>
                    <div v-if="quoteRequest.preferences?.length" class="mt-1.5 flex flex-wrap gap-1.5">
                        <span v-for="pref in quoteRequest.preferences" :key="pref" class="rounded-full bg-ivt-paper-2 px-2.5 py-1 text-[12.5px] font-semibold text-ivt-ink">{{ pref }}</span>
                    </div>
                    <p v-else class="mt-0.5 text-[15px] font-semibold text-ivt-ink-faint">Niciuna selectată</p>
                </div>
            </li>
            <li v-if="quoteRequest.notes" class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconPencilSimple class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Alte detalii</p>
                    <p class="mt-0.5 whitespace-pre-line break-words text-[15px] leading-snug text-ivt-ink">{{ quoteRequest.notes }}</p>
                </div>
            </li>
            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconUser class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Contact</p>
                    <p class="mt-0.5 break-words text-[15px] font-semibold leading-snug text-ivt-ink">{{ quoteRequest.name || '–' }}</p>
                    <p v-if="quoteRequest.phone" class="mt-0.5 text-[14px] text-ivt-ink-soft">{{ quoteRequest.phone }}</p>
                    <p v-if="quoteRequest.email" class="mt-0.5 break-all text-[14px] text-ivt-ink-soft">{{ quoteRequest.email }}</p>
                </div>
            </li>
            <li class="flex items-start gap-3.5 p-4 sm:px-6">
                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-ivt-paper-2 text-primary"><IconChats class="h-5 w-5" stroke-width="1.6" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.08em] text-ivt-ink-faint">Cum te contactează furnizorii</p>
                    <p class="mt-0.5 text-[15px] font-semibold leading-snug text-ivt-ink">{{ quoteRequest.platform_only ? 'Doar prin mesaje în platformă' : (quoteRequest.contact_method || '–') }}</p>
                </div>
            </li>
        </ul>
    </div>
</template>
