<script setup>
import { IconWarningCircle } from '@/icons';

defineProps({
    message: String,
});
</script>

<template>
    <div v-show="message">
        <p class="flex items-center gap-1 text-sm text-danger-600" role="alert">
            <IconWarningCircle class="h-4 w-4 flex-none" /> {{ message }}
        </p>
    </div>
</template>
