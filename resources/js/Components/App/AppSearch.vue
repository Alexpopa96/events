<script setup>
import { IconMagnifyingGlass, IconSliders, IconX } from '@/icons';

const model = defineModel({ type: String, default: '' });

defineProps({
    placeholder: { type: String, default: 'Caută…' },
    // Shows the round filter button on the right.
    filters: { type: Boolean, default: false },
    filterCount: { type: Number, default: 0 },
    compact: { type: Boolean, default: false },
    // For light backgrounds, where a white field needs an edge to be seen.
    bordered: { type: Boolean, default: false },
});

defineEmits(['filters']);
</script>

<template>
    <div class="flex items-center gap-2">
        <label class="flex min-w-0 flex-1 items-center gap-3 bg-white pl-4 pr-2 shadow-ivt-deep" :class="[compact ? 'h-12 rounded-2xl' : 'h-14 rounded-[20px]', bordered && 'ring-1 ring-ivt-ink/15']">
            <IconMagnifyingGlass class="h-5 w-5 flex-none text-primary" />
            <input
                v-model="model"
                type="search"
                enterkeyhint="search"
                autocomplete="off"
                :placeholder="placeholder"
                :aria-label="placeholder"
                class="w-full min-w-0 border-0 bg-transparent p-0 font-semibold text-ivt-ink placeholder:text-sm placeholder:font-medium placeholder:text-ivt-ink-faint focus:outline-none focus:ring-0 [&::-webkit-search-cancel-button]:hidden"
            />
            <button v-if="model" type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft" aria-label="Șterge căutarea" @click.prevent="model = ''">
                <IconX class="h-4 w-4" />
            </button>
        </label>
        <button
            v-if="filters"
            type="button"
            class="pressable relative flex flex-none items-center justify-center bg-ivt-accent-bright text-ivt-accent-ink shadow-glow-accent"
            :class="compact ? 'h-12 w-12 rounded-2xl' : 'h-14 w-14 rounded-[20px]'"
            aria-label="Filtre"
            @click="$emit('filters')"
        >
            <IconSliders class="h-6 w-6" />
            <span v-if="filterCount" class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-ivt-ink px-1 text-[11px] font-bold text-white ring-2 ring-white">{{ filterCount }}</span>
        </button>
        <!-- Extra square buttons, e.g. the date picker. -->
        <slot />
    </div>
</template>
