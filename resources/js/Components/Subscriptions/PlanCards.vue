<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { IconCheck, IconArrowRight, IconStorefront, IconCamera, IconVideoCamera } from '@/icons';

const props = defineProps({
    plans: { type: Array, default: () => [] },
});

const page = usePage();

/* Signed-in providers change plans from their dashboard; everyone else registers first. */
const ctaHref = computed(() => (page.props.auth.isProvider ? route('provider.subscription.index') : '/register'));

/* Tapping a card picks that plan; the recommended one is picked to start with. */
const PREVIEW = 3;
const selected = ref((props.plans.find((plan) => plan.is_highlighted) ?? props.plans[0])?.slug);
const selectedPlan = computed(() => props.plans.find((plan) => plan.slug === selected.value));

/* null = unlimited, 0 = not in the plan. */
const perks = (plan) => [
    { icon: IconStorefront, value: plan.max_listings, label: 'anunțuri' },
    { icon: IconCamera, value: plan.max_photos_per_listing, label: 'foto' },
    { icon: IconVideoCamera, value: plan.max_videos_per_listing, label: 'video' },
].filter((perk) => perk.value !== 0).map((perk) => ({ ...perk, text: perk.value === null ? '∞' : perk.value.toLocaleString('ro-RO') }));

const priceLabel = (plan) => (plan.price > 0 ? plan.price.toLocaleString('ro-RO') : '0');
</script>

<template>
    <div>
        <div role="radiogroup" aria-label="Alege un plan" class="grid gap-4 pt-3 lg:grid-cols-3 lg:items-stretch lg:gap-6 lg:pt-0">
            <div
                v-for="(plan, index) in plans"
                :key="plan.slug"
                v-reveal="index * 100"
                role="radio"
                tabindex="0"
                :aria-checked="selected === plan.slug"
                class="group relative flex cursor-pointer flex-col rounded-[28px] p-5 outline-none transition-all duration-300 focus-visible:ring-4 focus-visible:ring-primary/30 lg:p-9"
                :class="selected === plan.slug
                    ? 'bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night text-ivt-on-dark shadow-ivt-deep ring-2 ring-primary lg:-my-4 lg:py-12'
                    : 'bg-white shadow-ivt-soft ring-1 ring-ivt-line hover:-translate-y-1 hover:shadow-ivt-deep active:scale-[0.99]'"
                @click="selected = plan.slug"
                @keydown.enter.prevent="selected = plan.slug"
                @keydown.space.prevent="selected = plan.slug"
            >
                <span
                    v-if="plan.is_highlighted"
                    class="absolute -top-3 left-6 rounded-full bg-ivt-accent-bright px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.06em] text-ivt-accent-ink shadow-glow-accent lg:left-9"
                >
                    Recomandat
                </span>


                <div class="flex items-center gap-3.5">
                    <!-- Radio -->
                    <span
                        class="flex h-6 w-6 flex-none items-center justify-center rounded-full border-2 transition-all duration-300"
                        :class="selected === plan.slug ? 'scale-110 border-primary bg-primary text-white' : 'border-ivt-line bg-white text-transparent group-hover:border-ivt-ink-faint'"
                        aria-hidden="true"
                    >
                        <IconCheck class="h-3.5 w-3.5" stroke-width="3" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-display text-[21px] !font-extrabold leading-tight" :class="selected === plan.slug ? 'text-ivt-on-dark' : 'text-ivt-ink'">{{ plan.name }}</h3>
                        <p class="mt-0.5 text-[13px] leading-snug" :class="selected === plan.slug ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft'">{{ plan.description }}</p>
                    </div>
                    <div class="flex-none text-right">
                        <b class="block font-display text-[32px] font-bold leading-none tracking-tight tabular-nums lg:text-[44px]">{{ priceLabel(plan) }}</b>
                        <span class="mt-1 block text-[12px]" :class="selected === plan.slug ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">lei / lună</span>
                        <span v-if="plan.yearly_price" class="mt-0.5 block text-[12px] font-semibold" :class="selected === plan.slug ? 'text-ivt-accent-bright' : 'text-success-600'">
                            sau {{ plan.yearly_price.toLocaleString('ro-RO') }} lei / an
                        </span>
                    </div>
                </div>


                <!-- What the plan includes, at a glance -->
                <dl class="mt-5 grid grid-cols-3 gap-2">
                    <div v-for="perk in perks(plan)" :key="perk.label" class="rounded-2xl px-2 py-3 text-center transition-colors duration-300" :class="selected === plan.slug ? 'bg-white/10' : 'bg-ivt-paper-2'">
                        <component :is="perk.icon" class="mx-auto h-5 w-5" :class="selected === plan.slug ? 'text-ivt-accent-bright' : 'text-ivt-ink-faint'" />
                        <dd class="mt-1.5 font-display text-[20px] font-bold leading-none tabular-nums">{{ perk.text }}</dd>
                        <dt class="mt-1 text-[11.5px]" :class="selected === plan.slug ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-faint'">{{ perk.label }}</dt>
                    </div>
                </dl>

                <ul class="mt-5 flex flex-1 flex-col gap-2.5 border-t pt-5" :class="selected === plan.slug ? 'border-white/10' : 'border-ivt-line'">
                    <li
                        v-for="(feature, i) in plan.features"
                        :key="feature"
                        class="items-start gap-3 text-[14px] lg:flex"
                        :class="[
                            selected === plan.slug ? 'text-ivt-on-dark-dim' : 'text-ivt-ink-soft',
                            i >= PREVIEW && selected !== plan.slug ? 'hidden' : 'flex',
                        ]"
                    >
                        <span class="mt-px flex h-5 w-5 flex-none items-center justify-center rounded-full" :class="selected === plan.slug ? 'bg-ivt-accent-bright text-ivt-accent-ink' : 'bg-success-50 text-success-600'">
                            <IconCheck class="h-3 w-3" stroke-width="3" />
                        </span>
                        {{ feature }}
                    </li>
                    <li v-if="plan.features.length > PREVIEW && selected !== plan.slug" class="pl-8 text-[13px] font-semibold text-primary lg:hidden">
                        + {{ plan.features.length - PREVIEW }} avantaje · apasă pentru detalii
                    </li>
                </ul>

                <!-- Desktop: each card has its own button; phones use the bar below. -->
                <Link
                    :href="ctaHref"
                    class="pressable mt-7 hidden h-12 items-center justify-center gap-2 rounded-[18px] bg-primary text-[14px] font-bold text-white transition-shadow hover:shadow-glow-primary lg:flex"
                    :class="{ 'shadow-glow-primary': selected === plan.slug }"
                    @click.stop
                >
                    Alege {{ plan.name }} <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                </Link>
            </div>
        </div>

        <!-- Phones: the chosen plan and its button stay in reach while scrolling. -->
        <div v-if="selectedPlan" class="sticky bottom-[calc(var(--tabbar-h,0px)+0.5rem)] z-20 mt-4 rounded-[26px] bg-white/95 p-2 shadow-ivt-deep ring-1 ring-ivt-ink/[0.06] backdrop-blur-xl lg:hidden">
            <Link :href="ctaHref" class="pressable flex h-[52px] items-center justify-between gap-3 rounded-[20px] bg-primary px-5 text-[15px] font-bold text-white shadow-glow-primary">
                <span class="truncate">Continuă cu {{ selectedPlan.name }}</span>
                <span class="flex flex-none items-center gap-2 tabular-nums">
                    {{ priceLabel(selectedPlan) }} lei/lună <IconArrowRight class="h-4 w-4" stroke-width="2.5" />
                </span>
            </Link>
        </div>
    </div>
</template>
