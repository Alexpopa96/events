<script setup>
/* The one provider-area surface: white, thin border, soft shadow, rounded-2xl.
   `padded` adds the standard inner spacing; leave it off for lists or sections that bring their own. */
defineProps({
    as: { type: String, default: 'div' },
    padded: { type: Boolean, default: false },
    // Stack children with hairline dividers (used by FormSection groups).
    divided: { type: Boolean, default: false },
});
</script>

<template>
    <component
        :is="as"
        class="rounded-2xl border border-ivt-line bg-white shadow-sm shadow-ivt-ink/5"
        :class="[padded && 'p-5 sm:p-6', divided && 'divide-y divide-ivt-line']"
    >
        <slot />
    </component>
</template>
