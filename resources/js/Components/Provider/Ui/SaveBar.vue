<script setup>
import { IconCheckCircle } from '@/icons';
import Button from './Button.vue';

/* The floating save bar at the bottom of long forms. Sits above the mobile tab bar. */
defineProps({
    processing: { type: Boolean, default: false },
    saved: { type: Boolean, default: false },
    label: { type: String, default: 'Salvează' },
});
</script>

<template>
    <div class="sticky bottom-[4.5rem] lg:bottom-3 z-10 flex items-center gap-3 rounded-full border border-ivt-line bg-white/90 px-4 py-2.5 pl-5 shadow-[0_8px_30px_-10px_rgba(11,16,32,0.2)] backdrop-blur-xl">
        <Button type="submit" :loading="processing">{{ label }}</Button>
        <span v-if="saved" class="inline-flex items-center gap-1.5 text-sm text-success-600">
            <IconCheckCircle class="h-4 w-4" /> Salvat.
        </span>
        <slot />
    </div>
</template>
