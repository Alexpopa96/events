<script setup>
import ListingsMap from '@/Pages/Listings/Map.vue';

/* The providers map is the listings map pointed at providers: same page, other data and words.
   Everything Inertia sends falls through to it as props. */
</script>

<template>
    <ListingsMap kind="providers" />
</template>
