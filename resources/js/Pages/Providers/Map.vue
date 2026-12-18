<script setup>
import ListingsMap from '@/Pages/Listings/Map.vue';

/* The providers map is the listings map pointed at providers: same page, other data and words.
   The listings map has two root nodes (the <Head> and the page), so Inertia's props would not
   fall through to it by themselves; they are handed over explicitly. */
defineOptions({ inheritAttrs: false });
</script>

<template>
    <ListingsMap v-bind="$attrs" kind="providers" />
</template>
