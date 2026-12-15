<script setup>
// `html` must come from App\Support\RichText::html(), which sanitizes it.
defineProps({
    html: { type: String, required: true },
});
</script>

<template>
    <div class="space-y-3 break-words [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:pl-5" v-html="html" />
</template>
