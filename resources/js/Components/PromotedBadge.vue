<script setup>
defineProps({
    // The promoted day (yyyy-mm-dd), when the position was paid for that day only.
    date: { type: String, default: null },
});

const shortDay = (iso) => new Date(`${iso}T00:00:00`).toLocaleDateString('ro-RO', { day: 'numeric', month: 'short' });
</script>

<template>
    <span
        class="inline-flex w-fit items-center rounded-full border border-ivt-line bg-white/95 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.07em] text-ivt-ink-soft shadow-sm"
        :title="date ? 'Poziție plătită: furnizorul și-a promovat această zi liberă.' : 'Poziție plătită: furnizorul are un abonament cu poziționare prioritară.'"
    >
        <template v-if="date">Liber {{ shortDay(date) }} · </template>Promovat
    </span>
</template>
