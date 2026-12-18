<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { IconScale, IconX } from '@/icons';
import { useCompare } from '@/Composables/useCompare';

const page = usePage();
const { items, remove, clear, href, max } = useCompare();

// The comparison page has its own list; the bar would only repeat it.
// The listing and provider pages have their own action bar at the bottom.
const visible = computed(() => {
    page.url; // re-evaluate on every Inertia navigation
    return items.value.length > 0 && !['listings.compare', 'listings.show', 'providers.show'].includes(route().current());
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-4 opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="translate-y-4 opacity-0"
    >
        <div
            v-if="visible"
            class="fixed inset-x-3 bottom-[calc(var(--tabbar-h,0px)+0.75rem)] z-40 mx-auto max-w-xl rounded-[26px] bg-ivt-ink p-2.5 pl-3 text-white ring-1 ring-white/10 lg:bottom-6"
            role="region"
            aria-label="Anunțuri de comparat"
        >
            <div class="flex items-center gap-3">
                <ul class="flex min-w-0 flex-1 items-center gap-2 overflow-x-auto [scrollbar-width:none]">
                    <li v-for="item in items" :key="item.slug" class="relative flex-none">
                        <span class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-xl bg-white/10 ring-1 ring-white/20">
                            <img v-if="item.cover_url" :src="item.cover_url" alt="" class="h-full w-full object-cover" />
                            <IconScale v-else class="h-5 w-5 text-white/60" />
                        </span>
                        <button type="button" class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-white text-ivt-ink" :aria-label="`Scoate ${item.title}`" @click="remove(item.slug)">
                            <IconX class="h-3 w-3" stroke-width="3" />
                        </button>
                    </li>
                    <li v-for="n in max - items.length" :key="`empty-${n}`" class="hidden h-11 w-11 flex-none rounded-xl border border-dashed border-white/25 sm:block" aria-hidden="true" />
                </ul>
                <button type="button" class="hidden flex-none text-[12px] font-semibold text-white/60 hover:text-white sm:block" @click="clear">Golește</button>
                <Link
                    :href="href"
                    class="pressable flex flex-none items-center gap-2 rounded-full bg-primary px-5 py-3 text-[13.5px] font-bold text-white shadow-glow-primary"
                    :class="items.length < 2 && 'pointer-events-none opacity-50'"
                    :aria-disabled="items.length < 2"
                >
                    <IconScale class="h-4 w-4" /> Compară ({{ items.length }})
                </Link>
            </div>
            <p v-if="items.length < 2" class="mt-1.5 px-1 text-[11.5px] text-white/60">Alege cel puțin 2 anunțuri.</p>
        </div>
    </Transition>
</template>
