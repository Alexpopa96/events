<script setup>
import { computed, ref } from 'vue';
import { IconCaretDown, IconX } from '@/icons';
import SearchableSelectModal from '@/Components/SearchableSelectModal.vue';

/* Hero search field that picks its value in a modal. Options are
   `{ value, label, icon?, meta? }`; an empty string means "all". */
const props = defineProps({
    label: { type: String, required: true },
    placeholder: { type: String, required: true },
    icon: { type: [Object, Function], required: true },
    options: { type: Array, default: () => [] },
    title: { type: String, required: true },
    searchPlaceholder: { type: String, default: 'Caută…' },
});

const model = defineModel({ default: '' });
const open = ref(false);

const items = computed(() => [
    { id: '', name: props.placeholder },
    ...props.options.map((option) => ({ id: option.value, name: option.label, icon: option.icon, meta: option.meta })),
]);

const selectedName = computed(() => props.options.find((option) => option.value === model.value)?.label ?? '');

function select(id) {
    model.value = id;
    open.value = false;
}
</script>

<template>
    <div class="group relative flex items-center rounded-2xl transition-colors hover:bg-ivt-paper-2">
        <button type="button" aria-haspopup="dialog" class="flex h-full min-w-0 flex-1 items-center gap-3 rounded-2xl px-4 py-2.5 text-left" @click="open = true">
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-ivt-blue transition-colors group-hover:bg-white">
                <component :is="icon" class="h-[18px] w-[18px]" />
            </span>
            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                <span class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-ivt-ink-faint">{{ label }}</span>
                <span class="truncate text-[14.5px] font-semibold text-ivt-ink">{{ selectedName || placeholder }}</span>
            </span>
            <IconCaretDown v-if="!selectedName" class="h-4 w-4 flex-none text-ivt-ink-faint" />
        </button>
        <button
            v-if="selectedName"
            type="button"
            class="mr-4 flex h-6 w-6 flex-none items-center justify-center rounded-full text-ivt-ink-faint transition-colors hover:bg-ivt-paper-3 hover:text-ivt-ink"
            :aria-label="`Șterge ${label.toLowerCase()}`"
            @click="model = ''"
        >
            <IconX class="h-3.5 w-3.5" />
        </button>

        <SearchableSelectModal
            :show="open"
            :title="title"
            :options="items"
            :model-value="model"
            :search-placeholder="searchPlaceholder"
            theme="brand"
            @select="select"
            @close="open = false"
        />
    </div>
</template>
