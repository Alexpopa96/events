<script setup>
/* A form section: title and explanation on the left, the fields on the right.
   Stacks on phones. Put several inside <Card divided> so hairlines separate them. */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    // An icon component from '@/icons'.
    icon: { type: [Object, Function], default: null },
    id: { type: String, default: null },
});
</script>

<template>
    <section :id="id" class="scroll-mt-20 grid gap-x-10 gap-y-5 p-5 sm:p-7 lg:grid-cols-[13rem_1fr]">
        <header>
            <span v-if="icon" class="mb-3 flex h-9 w-9 items-center justify-center rounded-full bg-ivt-paper-2 text-primary">
                <component :is="icon" class="h-5 w-5" />
            </span>
            <h3 class="text-base font-semibold text-ivt-ink">{{ title }}</h3>
            <p v-if="description" class="mt-1 text-sm leading-relaxed text-ivt-ink-soft">{{ description }}</p>
            <slot name="aside" />
        </header>
        <div class="min-w-0"><slot /></div>
    </section>
</template>
