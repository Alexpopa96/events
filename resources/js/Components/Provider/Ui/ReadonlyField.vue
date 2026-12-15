<script setup>
import { IconLock } from '@/icons';

/* A value the provider can see but not change. Always shows a lock so it is clear
   the field is not editable, never a greyed-out input that looks broken. */
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '' },
    hint: { type: String, default: 'Nu se poate modifica' },
});
</script>

<template>
    <div class="min-w-0 rounded-xl border border-dashed border-ivt-line bg-ivt-paper-2/60 px-4 py-3" :title="hint">
        <dt class="flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">
            <span class="truncate">{{ label }}</span>
            <IconLock class="h-3.5 w-3.5 flex-none" :aria-label="hint" />
        </dt>
        <dd class="mt-1 break-words text-sm font-semibold" :class="value ? 'text-ivt-ink' : 'text-ivt-ink-faint'">{{ value || '—' }}</dd>
    </div>
</template>
