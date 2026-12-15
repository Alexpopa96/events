<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    icon: { type: [Object, Function], default: null },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-ivt-line bg-white px-5 py-14 text-center">
        <span v-if="icon" class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-ivt-paper-2 text-primary">
            <component :is="icon" class="h-7 w-7" />
        </span>
        <p class="font-display text-lg text-ivt-ink">{{ title }}</p>
        <p v-if="description" class="mt-1.5 max-w-sm text-sm leading-relaxed text-ivt-ink-soft">{{ description }}</p>
        <div v-if="$slots.default" class="mt-5"><slot /></div>
    </div>
</template>
