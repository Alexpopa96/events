<script setup>
defineProps({
    size: { type: String, default: 'md' }, // 'sm' | 'md' | 'lg'
    dark: { type: Boolean, default: false }, // white version, for dark backgrounds
});

const heights = { sm: 'h-8', md: 'h-9', lg: 'h-11' };
</script>

<template>
    <img
        src="/assets/logo-full.png"
        alt="EventsHub"
        width="1000"
        height="196"
        class="w-auto max-w-full object-contain"
        :class="[heights[size] ?? heights.md, { 'brightness-0 invert': dark }]"
    />
</template>
