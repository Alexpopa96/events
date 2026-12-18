<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconCircleNotch } from '@/icons';

/* Every provider-area button and button-styled link. Always a pill.
   primary   = the one main action on a screen (brand gradient)
   secondary = quiet alternative (soft grey)
   outline   = bordered, for actions next to a primary
   ghost     = text only, for cancel / back
   soft      = tinted violet, for secondary calls to action
   danger    = destructive (red) */
const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    href: { type: String, default: null },
    type: { type: String, default: 'button' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
});

const variants = {
    primary: 'bg-brand text-white shadow-sm shadow-primary/25 hover:brightness-110 hover:shadow-glow-primary',
    secondary: 'bg-ivt-paper-2 text-ivt-ink hover:bg-ivt-paper-3 hover:text-primary',
    outline: 'border border-ivt-line bg-white text-ivt-ink hover:border-primary/40 hover:text-primary',
    ghost: 'text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink',
    soft: 'bg-primary/10 text-primary hover:bg-primary hover:text-white',
    danger: 'bg-danger-500 text-white shadow-sm shadow-danger-500/25 hover:bg-danger-600',
};
const sizes = {
    sm: 'px-4 py-1.5 text-xs',
    md: 'px-6 py-2.5 text-sm',
    lg: 'px-7 py-3.5 text-sm',
};

// Phone, mail and other non-app links must be real anchors, not Inertia visits.
const external = computed(() => /^(tel:|mailto:)/.test(props.href ?? ''));

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full font-semibold transition-all duration-200 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-60',
    variants[props.variant] ?? variants.primary,
    sizes[props.size] ?? sizes.md,
    props.block && 'w-full',
]);
</script>

<template>
    <a v-if="external && !disabled" :href="href" :class="classes"><slot /></a>
    <Link v-else-if="href && !disabled" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :disabled="disabled || loading" :class="classes">
        <IconCircleNotch v-if="loading" class="h-4 w-4 animate-spin" />
        <slot />
    </button>
</template>
