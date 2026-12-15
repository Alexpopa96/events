<script setup>
import { computed } from 'vue';

/* The phone/tablet page header: a gradient block that continues the app bar.
   Desktop keeps each page's own hero, so this one is hidden from lg up. */
const props = defineProps({
    title: { type: String, default: '' },
    accent: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    // [{ value, label }] shown as glass tiles under the title.
    stats: { type: Array, default: () => [] },
    // Result lists: a slim header, so the first cards show without scrolling.
    compact: { type: Boolean, default: false },
    // Keeps the title for screen readers when the app bar already names the screen.
    hideTitle: { type: Boolean, default: false },
});

// Long titles (a request or category name) step down so they don't fill the screen.
const long = computed(() => `${props.title} ${props.accent}`.length > 32);
</script>

<template>
    <section class="app-hero relative z-20 lg:hidden">
        <div class="pointer-events-none absolute inset-0 overflow-hidden bg-gradient-to-br from-primary-deep via-primary to-ivt-blue shadow-glow-primary" :class="compact ? 'rounded-b-[28px]' : 'rounded-b-[48px]'">
            <div class="absolute -right-20 -top-24 h-80 w-80 rounded-full bg-primary-bright/70 blur-3xl animate-float-slow" />
            <div class="absolute -bottom-28 -left-16 h-72 w-72 rounded-full bg-ivt-blue-bright/45 blur-3xl animate-float-slower" />
            <div class="absolute right-4 top-6 h-32 w-32 rounded-full bg-ivt-accent-bright/35 blur-2xl" />
            <!-- Oversized rings, the header's signature shape. -->
            <div v-if="!compact" class="absolute -right-24 -top-16 h-64 w-64 rounded-full border-[28px] border-white/[0.07]" />
            <div v-if="!compact" class="absolute -right-8 top-0 h-32 w-32 rounded-full border border-white/20" />
        </div>

        <div class="app-rise relative mx-auto max-w-3xl" :class="compact ? 'px-4 pb-4 pt-1 sm:px-6' : 'px-5 pb-9 pt-5 sm:px-8'">
            <slot name="top" />
            <h1
                v-if="title"
                class="text-balance break-words font-display text-white"
                :class="[
                    compact ? 'text-[22px] !font-bold leading-tight' : '!font-extrabold leading-[1.02] !tracking-[-0.035em]',
                    !compact && (long ? 'text-[36px]' : 'text-[48px]'),
                    { 'sr-only': hideTitle },
                ]"
            >
                {{ title }}
                <span v-if="accent" class="text-ivt-accent-bright" :class="{ block: !compact }">{{ accent }}</span>
            </h1>
            <p v-if="subtitle" class="text-white/80" :class="compact ? 'mt-1 text-[13px] font-medium' : 'mt-4 max-w-sm text-[16px] leading-relaxed'">{{ subtitle }}</p>

            <dl v-if="stats.length" class="mt-6 flex gap-3">
                <div v-for="stat in stats" :key="stat.label" class="flex min-w-0 flex-1 flex-col-reverse justify-end rounded-[22px] bg-white/10 px-4 py-3.5 ring-1 ring-white/20">
                    <dt class="truncate text-[12px] text-white/70">{{ stat.label }}</dt>
                    <dd class="font-display text-[30px] font-bold leading-none text-white">{{ stat.value }}</dd>
                </div>
            </dl>

            <div v-if="$slots.default" :class="!compact ? 'mt-7' : (!hideTitle || subtitle) && 'mt-3'">
                <slot />
            </div>
        </div>
    </section>
</template>
