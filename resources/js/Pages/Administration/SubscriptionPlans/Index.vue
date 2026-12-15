<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    IconArrowRight,
    IconBolt,
    IconCheck,
    IconImage,
    IconMoney,
    IconPencilSimple,
    IconStack,
    IconStar,
    IconUsers,
    IconVideoCamera,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';

const props = defineProps({
    plans: Array,
});

const page = usePage();
const canEdit = computed(() => page.props.auth.can.editSubscriptionPlans);

const subscribers = computed(() => props.plans.reduce((sum, plan) => sum + plan.subscribers_count, 0));
const revenue = computed(() => props.plans.reduce((sum, plan) => sum + plan.price * plan.subscribers_count, 0));
const currency = computed(() => props.plans[0]?.currency ?? 'RON');

const stats = computed(() => [
    { label: 'Planuri active', value: `${props.plans.filter((plan) => plan.is_active).length} din ${props.plans.length}`, icon: IconStack, tone: 'bg-ivt-blue-soft text-ivt-blue' },
    { label: 'Furnizori cu abonament', value: subscribers.value, icon: IconUsers, tone: 'bg-success-50 text-success-600' },
    { label: 'Valoare lunară estimată', value: `${revenue.value.toLocaleString('ro-RO')} ${currency.value}`, icon: IconMoney, tone: 'bg-warning-50 text-warning-600' },
]);

const share = (plan) => (subscribers.value ? Math.round((plan.subscribers_count / subscribers.value) * 100) : 0);

// The same look the plan has on the public pricing page.
const dark = (plan) => plan.is_highlighted && plan.is_active;

// For the limits, null means unlimited.
const limits = (plan) => [
    { label: 'Anunțuri', value: plan.max_listings, icon: IconStack },
    { label: 'Fotografii / anunț', value: plan.max_photos_per_listing, icon: IconImage },
    { label: 'Video / anunț', value: plan.max_videos_per_listing, icon: IconVideoCamera },
];
</script>

<template>
    <Head title="Planuri de abonament" />
    <Layout title="Planuri de abonament" :breadcrumbs="['Administrare', 'Planuri']">
        <div class="space-y-6">
            <dl class="grid gap-3 sm:grid-cols-3">
                <div v-for="stat in stats" :key="stat.label" class="flex items-center gap-4 rounded-2xl border border-ivt-line bg-white p-4 shadow-ivt-soft">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl" :class="stat.tone">
                        <component :is="stat.icon" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <dt class="text-[13px] font-medium text-ivt-ink-soft">{{ stat.label }}</dt>
                        <dd class="text-2xl font-bold tabular-nums text-ivt-ink">{{ stat.value }}</dd>
                    </div>
                </div>
            </dl>

            <div class="grid gap-5 pt-3 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="plan in plans"
                    :key="plan.id"
                    class="relative flex flex-col rounded-3xl p-6 transition-transform duration-200 hover:-translate-y-1 sm:p-7"
                    :class="[
                        dark(plan) ? 'bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night text-ivt-on-dark shadow-glow-blue' : 'border border-ivt-line bg-white text-ivt-ink shadow-ivt-soft',
                        !plan.is_active && 'border-dashed',
                    ]"
                >
                    <span v-if="dark(plan)" class="absolute -top-3 left-7 inline-flex items-center gap-1 rounded-full bg-brand px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                        <IconStar class="h-3 w-3" /> Recomandat
                    </span>

                    <div class="flex items-start justify-between gap-3">
                        <h2 class="min-w-0 break-words font-display text-xl font-medium" :class="dark(plan) && 'text-white'">{{ plan.name }}</h2>
                        <span
                            class="inline-flex flex-none items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="dark(plan) ? 'bg-white/10' : plan.is_active ? 'bg-success-50 text-success-600' : 'bg-ivt-paper-2 text-ivt-ink-soft'"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="dark(plan) ? 'bg-success-400' : 'bg-current'"></span>
                            {{ plan.is_active ? 'Activ' : 'Inactiv' }}
                        </span>
                    </div>
                    <p class="mt-2 min-h-10 text-[13px]" :class="dark(plan) ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft'">{{ plan.description }}</p>

                    <p class="mt-4 flex flex-wrap items-baseline gap-1.5">
                        <b class="font-display text-[42px] font-bold tabular-nums leading-none tracking-tight">{{ plan.price.toLocaleString('ro-RO') }}</b>
                        <span class="text-[13px] font-semibold" :class="dark(plan) ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">{{ plan.currency }} / lună</span>
                    </p>

                    <dl class="mt-6 grid grid-cols-3 gap-2">
                        <div v-for="limit in limits(plan)" :key="limit.label" class="flex flex-col items-center rounded-2xl px-2 py-3 text-center" :class="dark(plan) ? 'bg-white/5' : 'bg-ivt-paper-2/60'">
                            <component :is="limit.icon" class="h-4 w-4" :class="dark(plan) ? 'text-ivt-blue-bright' : 'text-primary'" />
                            <dd class="mt-1.5 text-xl font-bold tabular-nums" :aria-label="limit.value === null ? 'Nelimitat' : undefined">{{ limit.value ?? '∞' }}</dd>
                            <dt class="text-[11px] leading-tight" :class="dark(plan) ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">{{ limit.label }}</dt>
                        </div>
                    </dl>

                    <p v-if="plan.allows_featured_placement" class="mt-3 flex items-center gap-2 text-xs font-semibold" :class="dark(plan) ? 'text-ivt-blue-bright' : 'text-primary'">
                        <IconBolt class="h-4 w-4 flex-none" /> Poziționare prioritară în căutare
                    </p>

                    <ul v-if="plan.features.length" class="mt-5 space-y-3 border-t pt-5" :class="dark(plan) ? 'border-white/10' : 'border-ivt-line'">
                        <li v-for="(feature, index) in plan.features" :key="index" class="flex items-start gap-2.5 text-sm" :class="dark(plan) ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft'">
                            <span class="mt-0.5 flex h-4 w-4 flex-none items-center justify-center rounded-full" :class="dark(plan) ? 'bg-ivt-blue-bright/20 text-ivt-blue-bright' : 'bg-primary/10 text-primary'">
                                <IconCheck class="h-2.5 w-2.5" stroke-width="3" />
                            </span>
                            <span class="min-w-0 break-words">{{ feature }}</span>
                        </li>
                    </ul>

                    <div class="mt-auto pt-6">
                        <Link :href="route('administration.subscriptions.index', { plan: plan.id })" class="group block">
                            <span class="flex items-center justify-between gap-2 text-sm">
                                <span class="inline-flex items-center gap-1.5 font-semibold">
                                    <span class="tabular-nums">{{ plan.subscribers_count }}</span>
                                    {{ plan.subscribers_count === 1 ? 'abonat' : 'abonați' }}
                                    <IconArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                                </span>
                                <span class="text-xs tabular-nums" :class="dark(plan) ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">{{ share(plan) }}% din total</span>
                            </span>
                            <span class="mt-2 block h-1.5 overflow-hidden rounded-full" :class="dark(plan) ? 'bg-white/10' : 'bg-ivt-paper-2'">
                                <span class="block h-full rounded-full bg-primary" :style="{ width: share(plan) + '%' }"></span>
                            </span>
                        </Link>

                        <Link
                            v-if="canEdit"
                            :href="route('administration.subscription-plans.edit', plan.id)"
                            class="mt-5 flex items-center justify-center gap-1.5 rounded-full bg-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary-bright"
                        >
                            <IconPencilSimple class="h-4 w-4" /> Editează planul
                        </Link>
                    </div>
                </article>
            </div>
        </div>
    </Layout>
</template>
