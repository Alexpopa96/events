<script setup>
import { IconTag } from '@/icons';

/* The provider's own discount on a listing card, e.g. "-20% luni–joi". */
defineProps({
    label: { type: String, required: true },
});
</script>

<template>
    <span class="inline-flex w-fit max-w-full items-center gap-1 rounded-full bg-brand px-2.5 py-1 text-[11px] font-bold text-white shadow-sm" :title="label">
        <IconTag class="h-3 w-3 flex-none" /> <span class="truncate">{{ label }}</span>
    </span>
</template>
